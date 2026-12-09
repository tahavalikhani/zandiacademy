# Setting up the academy page: the plan

Go step by step. Each step ends with Shima's approval, logged in docs/decisions.md. Don't start a step before the previous one is approved, unless she asks. Keep each message short and show images.

Status: tick the box when she approves.

## Step 0. Quiet setup (no questions unless something is missing)
- [x] Repository set up from the handover, fonts installed, test frames rendered and checked. (9 Dec 2026. The October engine rendered all three test frames correctly. Shima then chose a section of the website repository over a separate one: this folder, instagram/. The reels use the newer maker already there, tools/video/phrase-reel/.)
- [x] zandiacademy.com read: courses, current prices, placement test page, registration, contact links. Differences from docs/academy.md noted at the top of that file. (Read from the website code: the live site is unreachable from a cloud session, by the proxy and by web fetch.)
- [x] From Shima: Peyda font files, logo files, the new page's handle if it already exists. (Fonts and logos are the ones already in this repository, as Shima said. Handle: @zandiacademy.)
Then tell her in two lines that everything is ready and what comes first.

## Step 1. Handle and name
- [x] Ask whether the page already exists. (Handle: @zandiacademy, Shima, 9 Dec 2026.) If not, propose 3 handles that are short and easy to spell (for example zandi.academy, zandiacademy, zandiacademy.fr). She checks which are free in the app.
- [x] Name field (it is searchable): propose 2 options mixing Persian and Latin keywords, for example «آموزش زبان فرانسه | Zandi Academy». Check the current length limit in the app. (Approved 9 Dec 2026: «آکادمی زندی | زبان فرانسه», 25 characters. Guides put the limit at 30; Instagram does not publish it, the Edit profile counter shows it.)

## Step 2. Bio
- [x] Write 3 options, each from a different angle: (Done 9 Dec 2026. She chose her own text instead, "for now"; it is in docs/profile.md.)
  - Result: speaking French in real situations
  - Method: conversation-based recorded courses A1 to B1, with Telegram support
  - Proof: 5000+ learners, a teacher who lives in Paris
- Rules: under 150 characters (count them and show the count), 3 or 4 short lines, a few well-chosen emojis, the last line points to the link. Only facts from the site and docs/academy.md.
- [x] Show each option on a phone-size profile mockup (profile picture circle, name, bio, link) so she sees it like Instagram. Recommend one.

## Step 3. Link in bio
- Use only pages that already exist on zandiacademy.com. Don't build pages; the website is off limits here.
- [x] Recommend a main link, probably the courses page or the homepage, with a tracking tag so she can see bio visits in her site stats if the site has them: ?utm_source=instagram&utm_medium=bio&utm_campaign=academy_page. Explain this in one plain sentence.
- [x] Instagram allows several links. Suggest the free placement test and the Telegram channel as extras. She picks. (9 Dec 2026: all three, courses first. docs/profile.md.)

## Step 4. Profile picture
- [x] From her logo file, make 2 or 3 versions, for example the navy badge filling the circle, the badge on Craie, the mark alone on navy. 1080×1080 PNG, logo centered with enough padding for the circle crop.
- [x] Show each version big and at real phone size (a circle about 110 px wide) on the profile mockup. Recommend the one that still reads when tiny.
- [x] Save the approved file in assets/profile/. (9 Dec 2026: navy, option 1 of 3. docs/profile.md.)

## Step 5. Highlights (3 to 5)
- [x] First agree on what each highlight is for. No design yet. (9 Dec 2026: all six, see docs/profile.md for the order.) Offer these candidates and let her pick 3 to 5 and the order:
  - دوره‌ها: what each level is, for whom, price, how to buy
  - تعیین سطح: the free placement test, how to keep your result
  - نتایج / نظرات: learner messages and results (only with permission)
  - سوالات: Spot Player, devices, payment in rial or euro, Telegram support, how long a course takes
  - نمونه درس: short real clips from the courses
  - پادکست: Bonjour Monjour
- [x] Then the covers: one style for all, from the brand palette, simple line icons, short Persian labels (Instagram cuts long names; aim for about 10 characters). Show 2 or 3 cover styles as a row of circles like on the profile. 1080×1920 PNG with the icon inside the central circle.
- [x] For each chosen highlight, a short checklist of the stories that go inside. (9 Dec 2026, her changes included. No prices in highlight stories: a story that sells ends with a link sticker to its website page, so a price change never means remaking a story.)
  - نظرات, 6 to 10: one student message per story, with their name (permission given).
  - دوره‌ها, 6: which course is for me; A1; A2; B1; مکالمه A1 and A2; what every main course includes. The croissant may appear here or in نظرات, with its own expression.
  - پادکست, 5: Bonjour (the microphone); what's inside; the topics; how it works; free episodes on the website plus the call to action. No sample story, and nothing about courses (story 5, the free month with each main course, removed 9 Dec 2026).
  - نمونه درس: she uploads the clips herself.
  - سوالات, 8: the website's own questions and answers, one per story; the croissant asks.
  - تعیین سطح, 3: what the test is; how it works; sign up to keep the result.
- [x] Make the stories. (9 Dec 2026: all approved, final files sent to her. 31 stories, 6 of them moving. The maker and its rules: ../tools/video/highlights/README.md.)
- [x] Save approved covers in assets/highlights/. (9 Dec 2026: light style, podcast = its mic on purple.)

## Step 6. Content (after steps 1 to 5)
- [ ] Talk about the mix of reels, carousels and stories, the weekly rhythm, and how the first 9 posts look together on the grid.
- Reels: the approved sentence reel (../docs/video-editing.md §10, ../tools/video/phrase-reel/). For each one she sends a topic, a hook (with the red word) and 4 to 7 sentence pairs; Claude makes the voice with ElevenLabs. She will describe more reel, post and story layouts later.
- Carousels: start from the designs she ranked (Carnet, Fiche, Split). Show options before producing a series.
- Stories: light daily formats in brand style (quiz and poll stickers, this-or-that, a sentence of the day, behind the scenes).
- Captions: human Persian in her voice, a clear call to action, hashtags mixing Persian, French and English.

## Sizes (check the current Instagram specs before producing; they change)
- Profile picture: 1080×1080, shown as a small circle.
- Feed posts and carousels: 1080×1350 (4:5). The profile grid shows a narrower 3:4 crop, so keep key content in the middle.
- Reels and stories: 1080×1920. Reel text stays inside x 80 to 1000 and y 250 to 1500.
- Highlight covers: 1080×1920, icon inside the central circle.
