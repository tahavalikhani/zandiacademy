"""Put the finished stories in Instagram order, with each highlight's cover and
the link sticker guide, in final/zandiacademy-highlights/ and a zip beside it."""
import json, pathlib, shutil

ROOT = pathlib.Path(__file__).resolve().parents[3]
COVERS = ROOT / "instagram/assets/highlights"
UTM = "?utm_source=instagram&utm_medium=highlight&utm_campaign=academy_page"
PLAN = [("1-nazarat", "nazarat", "نظرات"), ("2-doreha", "doreha", "دوره‌ها"), ("3-podcast", "podcast", "پادکست"),
        ("4-nemoone-dars", None, "نمونه درس"), ("5-soalat", "soalat", "سوالات"), ("6-taeen-sath", "taeen", "تعیین سطح")]

d = json.load(open("out/index.json"))
root = pathlib.Path("final/zandiacademy-highlights")
shutil.rmtree(root, ignore_errors=True); root.mkdir(parents=True)
lines = ["Zandi Academy highlights, in order", "",
         "Post each folder's stories in number order, then save them to the highlight.",
         "Moving stories are MP4 (with soft music). The rest are PNG.",
         "Cover: when you make the highlight, choose Edit cover and pick 00-cover.png from the same folder.", ""]
for folder, key, fa in PLAN:
    f = root / folder; f.mkdir()
    shutil.copy(COVERS / f"{folder}.png", f / "00-cover.png")
    lines.append(f"{folder}  ({fa})")
    if key is None:
        lines += ["  Your own lesson clips. Nothing to add from here.", ""]; continue
    for i, s in enumerate(d["order"][key], 1):
        ext = "mp4" if s in d["move"] else "png"
        shutil.copy(f"out/{s}.{ext}", f / f"{i:02d}.{ext}")
        if s in d["stick"]:
            _, text, url = d["stick"][s]
            lines += [f"  {i:02d}.{ext}: add a link sticker", f"     text: {text}", f"     link: https://{url}{UTM}"]
    lines.append("")
(root / "stickers.txt").write_text("\n".join(lines), encoding="utf-8")
shutil.make_archive("final/zandiacademy-highlights", "zip", "final", "zandiacademy-highlights")
print("final/zandiacademy-highlights.zip")
