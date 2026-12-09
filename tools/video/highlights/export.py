"""Export the website copy the highlight stories quote, through the theme's own getters.

Runs PHP on the command line against tests/wp-stub.php and writes out/site.json.
The PHP lives in this .py file on purpose: the theme folder is web-served, so a
.php script here could be requested from the live site.
"""
import json, pathlib, subprocess

ROOT = pathlib.Path(__file__).resolve().parents[3]
PHP = r"""<?php
$root = getenv('ZANDI_ROOT');
require "$root/tests/wp-stub.php";
foreach ( array( 'template-tags', 'icons', 'content', 'courses', 'placement' ) as $f ) { require_once "$root/inc/$f.php"; }
$c = zandi_courses_data();
$keep = array();
foreach ( array( 'a1', 'a2', 'b1', 'conversation-a1', 'conversation-a2' ) as $k ) {
	$keep[ $k ] = array_intersect_key( $c[ $k ], array_flip( array( 'title', 'level', 'subtitle', 'tagline', 'about_intro', 'outcomes', 'who_for', 'who_for_first', 'who_not_for', 'hero_lead', 'lead', 'short', 'card_text', 'video_min', 'video_max', 'duration', 'info_rows', 'deliverables', 'coming_soon' ) ) );
}
$rev = array();
foreach ( zandi_testimonials() as $t ) { $rev[] = array( 'name' => $t['name'], 'courses' => $t['courses'], 'quote' => $t['quote'], 'len' => mb_strlen( $t['quote'] ), 'lines' => substr_count( $t['quote'], "\n" ) + 1 ); }
echo json_encode( array(
	'courses' => $keep,
	'deliverables_a1' => zandi_course_deliverables( $c['a1'] ),
	'testimonials_copy' => zandi_testimonials_copy(),
	'faqs' => zandi_faqs(),
	'placement' => zandi_placement_copy(),
	'reviews' => $rev,
), JSON_UNESCAPED_UNICODE );
"""

def export(out="out/site.json"):
    r = subprocess.run(["php"], input=PHP, capture_output=True, text=True, env={"ZANDI_ROOT": str(ROOT), "PATH": "/usr/bin:/bin:/usr/local/bin"})
    if r.returncode:
        raise SystemExit("export failed:\n" + r.stderr + r.stdout[:2000])
    data = json.loads(r.stdout)
    pathlib.Path(out).parent.mkdir(parents=True, exist_ok=True)
    json.dump(data, open(out, "w"), ensure_ascii=False, indent=1)
    return data

if __name__ == "__main__":
    d = export(); print("courses", list(d["courses"]), "reviews", len(d["reviews"]), "faqs", len(d["faqs"]))
