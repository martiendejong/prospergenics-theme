#!/usr/bin/env python3
"""
Generate the personal profile pages (people/<slug>/index.html) and the two list
pages (../experts/index.html, ../community/index.html) from PROFILES below.

    python build-profiles.py

One shared template, one data block: edit a member here and re-run, never edit
the generated pages by hand. The homepage slider (../index.html) links to
people/<slug>/.

These profiles are deliberately NOT a LinkedIn clone. LinkedIn is for
connecting; ProsperGenics profiles centre on the person's STORY and the VALUE
they contribute - including people who are not on LinkedIn at all. CV facts
(work, education) are present but secondary. Expertises can carry endorsements
(shown only when real endorsement data exists - never invent endorsers).

tags: "expert" puts a person on /experts/, "member" on /community/. A person can
be both; an external expert is just "expert".
"slider": True puts a person on the homepage "Meet the alchemists" slider; the
cards in ../index.html are generated from it (write_slider, audit CON-10), so the
slider can't drift from PROFILES (tests/test-2026-people-sync.php). Who is on it
is the owner's call: today Sjoerd (expert only) is on it and Farid (member) is not.
Keep the number of slider people a multiple of 3 (the build stops otherwise).
"members": every person is on the /members/ list unless the profile says
"members": False ("members are a subset of people", Martien 7 Nov, card #6517). Today all
13 are on it: Sjoerd and Lou as supporting members, Farid as a community member.
"img" must be a .webp portrait in ../assets/ (the build stops otherwise, card #6523).

Also generated from PROFILES:
  ../wp/inc/people.json  name/role/photo per slug, for WordPress (an /in/ account
                         linked to a person through user meta _pg_people_slug
                         links to /people/<slug>/ and borrows the photo and role),
                         plus quote, expertises and the /members/ flag: the theme
                         builds the /members/ list cards from it (cards #6516, #6517)
  members-collection.json  the same people as records for the jengo-listings
                         "members" collection (deploy_collections.py), so the
                         listings API can be brought back in line (card #6516)
  .htaccess              the security headers WordPress sends, for every page under /people/
                         (Apache serves these files itself, card #6449; ../static_headers.py),
                         and /people/ itself: a real 301 to the /members/ list (card #7226);
                         ../experts/.htaccess and ../community/.htaccess get the same headers
  index.html             the same as a meta refresh, the fallback where .htaccess is ignored (CON-15)

Asset URLs are relative so the pages work in the static preview;
deploy-wp-theme-vimexx.py rewrites them to the theme directory on upload.
"""
import json, os, sys

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
import site_chrome  # noqa: E402  shared header, mobile menu and footer
import static_headers  # noqa: E402  the security headers for the static folders' .htaccess (#6449)

HERE = os.path.dirname(os.path.abspath(__file__))
SITE = "https://test.prospergenics.com"
# Pages built for any other SITE (test, sandboxes) get noindex; switch SITE to this at launch.
PRODUCTION_SITE = "https://prospergenics.com"


def head_meta(url, title, description, image):
    """robots (noindex off production), canonical and sharing tags for a static page."""
    from html import escape
    tags = [] if SITE == PRODUCTION_SITE else ['<meta name="robots" content="noindex" />']
    tags += [
        f'<link rel="canonical" href="{escape(url)}" />',
        '<meta property="og:type" content="profile" />' if "/people/" in url else '<meta property="og:type" content="website" />',
        '<meta property="og:site_name" content="ProsperGenics" />',
        f'<meta property="og:title" content="{escape(title)}" />',
        f'<meta property="og:description" content="{escape(description)}" />',
        f'<meta property="og:url" content="{escape(url)}" />',
        f'<meta property="og:image" content="{escape(image)}" />',
        '<meta name="twitter:card" content="summary_large_image" />',
    ]
    return "\n".join(tags)
FALLBACK = "This part of the story is still being written."

# expertises: list of {"name": ..., "endorsers": [names]} - endorsers optional and
# ONLY real ones (an endorsement someone actually gave), never placeholder names.
PROFILES = [
    {
        # Lesiamon, 19 Nov: legal names and the facts from the old team pages (/martien-2/ etc.);
        # the titles stay as they were: Martien "Founder", the four others "Founding team" (#6529).
        "slug": "martien", "name": "Martien de Jong", "role": "Software Developer, Founder",
        "pronouns": "he/him",
        "tags": ["expert", "member"], "slider": True,
        "img": "martien.webp", "pos": "45% 25%",
        "quote": "I'm building Jengo, our AI agent platform. It runs most of what we ship.",
        "story": "Martien has been building software professionally since 2006: hospital systems, government platforms, rail apps, SEO automation. He started as a software developer and IT trainer, and years of work for businesses and non-profits, at home and abroad, taught him that technology only matters when it empowers people. Somewhere along the way the question shifted from \"what can I build\" to \"how is value actually created\". ProsperGenics is his answer in progress: a community spanning the Netherlands and Kenya where people create value for themselves and each other, with software as the lever. Every project is a co-creation across borders and cultures: he brings technical expertise and an honest perspective, communities bring local knowledge, creativity and drive. People come first: clear communication, transparency, the courage to learn from failure and the ability to simplify the complex. Today he builds Jengo, the AI agent platform that runs most of what the community ships, and he is open to new connections, whether you are an entrepreneur, investor, changemaker or student.",
        "contributions": [
            ("Jengo, the AI agent platform", "The system behind most of the community's products: autonomous agents that build, deploy and maintain real software."),
            ("The ProsperGenics community", "Founded the community and connects its Dutch and Kenyan sides: investment, training and real projects."),
            ("Empowerment across borders", "Helps Dutch coaches build their online presence, empowers Kenyan youth in AI and works with Maasai communities on cultural preservation."),
            ("Developer training", "Brings new developers from first steps to shipping production work."),
            ("Claude Code & Cursor coaching", "Direct, hands-on coaching for Dutch development teams. More on his website, <a href=\"https://martiendejong.nl\">martiendejong.nl</a>."),
        ],
        "expertises": [
            {"name": "AI agents & LLM systems"},
            {"name": ".NET & web platforms"},
            {"name": "Software architecture"},
            {"name": "SEO automation"},
            {"name": "Most programming languages"},
            {"name": "C#"},
            {"name": "JavaScript & TypeScript"},
            {"name": "PHP"},
            {"name": "Python"},
            {"name": "IT training"},
            {"name": "Claude Code & Cursor coaching"},
        ],
        "expert_categories": ["ai-agents", "software-dev"],
        "work": [
            ("Founder & lead developer", "ProsperGenics", "Builds Jengo, the AI agent platform, and leads development across the community's products."),
            ("Independent software developer & IT trainer", "Netherlands and abroad", "Two decades of web platforms and automation for businesses and non-profits, including Dutch healthcare, government and rail."),
        ],
        "education": [
            ("Hogere Informatica", "Hogeschool Windesheim, Zwolle", "2002 - 2006"),
            ("HAVO, Economie & Maatschappij", "Greijdanus College, Zwolle", "1997 - 2001"),
        ],
    },
    {
        "slug": "simitia", "name": "Simitia Mpoe", "role": "Founding team, Software Developer, Founder of Maa-Link Ride",
        "aka": "Sandra", "pronouns": "she/her",
        "tags": ["expert", "member"], "slider": True,
        "img": "sandra_profile-300x300.webp", "pos": "center 25%",
        "quote": "I design and build web products, and I'm growing my own business with everything I learn.",
        "story": "Simitia came to the community to build, and that is exactly what she does: web products, design work, her own ventures. As part of the ProsperGenics founding team she leads the team in Kenya, and she is the personal assistant to Martien de Jong. She organises fundraisers for the sick and the elderly. Her newest venture is Maa-Link Ride, a ride-hailing app like Uber or Bolt that she is building. Every project adds a skill, and every skill flows back into her own business. She is one of the clearest examples of the ProsperGenics loop: learn by building, build to create value, reinvest the value in yourself.",
        "contributions": [
            ("Team lead in Kenya", "Leads the ProsperGenics team in Kenya."),
            ("Design & front-end work", "Designs and builds interfaces across the community's websites and products."),
            ("Fundraisers", "Organises fundraisers for the sick and the elderly."),
            ("Maa-Link Ride", "Founder of Maa-Link Ride, a ride-hailing app like Uber or Bolt that she is building."),
            ("Her own ventures", "Growing her own business with the skills she picks up in the community."),
        ],
        "expertises": [
            {"name": "Web design"},
            {"name": "Front-end development"},
            {"name": "Entrepreneurship"},
            {"name": "Team leadership"},
            {"name": "Fundraising"},
        ],
        "expert_categories": ["web-design", "business"],
        "work": [
            ("Founding team, team lead in Kenya & software developer", "ProsperGenics", "Leads the team in Kenya, with design and front-end work on the community's websites and products."),
            ("Personal assistant to Martien de Jong", "", ""),
            ("Founder", "Maa-Link Ride", "Building a ride-hailing app like Uber or Bolt."),
            ("Entrepreneur", "", "Building her own business alongside her development work."),
        ],
        "education": [
            ("Hands-on developer training", "ProsperGenics", "Learning by building, on real projects with real users."),
        ],
    },
    {
        "slug": "diko", "name": "Diko Mohammed", "role": "Founding team, Software Developer, Co-Founder of Afrigentic",
        "pronouns": "she/her",
        "tags": ["expert", "member"], "slider": True,
        "img": "diko_profile-300x300.webp", "pos": "center 30%",
        "quote": "I turn opportunities into products. Right now that means integrations and new partnerships.",
        "story": "Diko's talent is seeing the opportunity before anyone else does, and then actually building it. She is a project manager, software developer and tech problem-solver in one: a hybrid of project leadership and hands-on development who turns ideas into scalable digital solutions. With a strong eye for detail and a passion for clean, efficient code, she thrives in fast-paced environments, leading teams and shipping features. She is part of the ProsperGenics founding team and co-founded her own AI company, Afrigentic, which builds AI agents and LLM solutions. Inside the community she develops software; outside it she opens doors: integrations, partnerships, contacts that connect ProsperGenics products to the wider tech world.",
        "contributions": [
            ("Project leadership", "Leads teams and ships features, turning ideas into scalable digital solutions."),
            ("Partnerships & integrations", "Connects the community's products to outside platforms and partners."),
            ("Product development", "Builds and ships software across community projects, with clean, efficient code."),
            ("Afrigentic", "Co-founded Afrigentic, her own AI company, which builds AI agents and LLM solutions."),
        ],
        "expertises": [
            {"name": "Project management"},
            {"name": "Software development"},
            {"name": "Integrations"},
            {"name": "Business development"},
            {"name": "Tech problem-solving"},
            {"name": "AI agents"},
            {"name": "LLMs"},
        ],
        "expert_categories": ["software-dev", "ai-agents", "business"],
        "work": [
            ("Founding team, project manager & software developer", "ProsperGenics", "Project leadership and hands-on development: products, integrations and partner contacts."),
            ("Co-Founder of Afrigentic", "", "Her own AI company: AI agents and LLMs."),
        ],
        "education": [
            ("Hands-on developer training", "ProsperGenics", "Learning by building, on real projects with real users."),
        ],
    },
    {
        "slug": "sjoerd", "name": "Sjoerd Schepman", "role": "Curator Perridon Holdings, Supporting member",
        "tags": ["expert"], "slider": True,
        "img": "sjoerd-wide.webp", "pos": "50% 15%",
        "quote": "I curate the Perridon collection, researching the provenance and the stories behind every piece.",
        "story": "Sjoerd curates the Perridon art collection: researching where each work comes from, who held it, and what its story is. With the ProsperGenics team he explores how software can serve that work, from provenance research tooling to making a collection's knowledge accessible.",
        "contributions": [
            ("Provenance research", "Researches and documents the history of the works in the Perridon collection."),
            ("Provenance tooling", "Works with the team on digital tools for provenance research and collection management."),
        ],
        "expertises": [
            {"name": "Art curation"},
            {"name": "Provenance research"},
            {"name": "Collection management"},
        ],
        "expert_categories": ["art"],
        "work": [
            ("Curator", "Perridon Holdings", "Manages and researches the art collection."),
            ("Collaborator", "ProsperGenics", "Works with the team on provenance research tooling."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "faith", "name": "Faith Nkumun", "role": "Entrepreneur, Community member",
        "tags": ["member"], "slider": True,
        "img": "faith-nkumun-300x300.webp", "pos": "center 20%",
        "quote": "I had a small store in Oloolaimutia. Here I learned the business skills to take it further.",
        "story": "Faith ran a small store in Oloolaimutia, Kenya. She joined the community to learn the business side of her business: bookkeeping, planning, trade. What she learned, she now applies to take her store further, and what she proves, she passes on to others around her.",
        "contributions": [
            ("A growing local business", "Her store serves the Oloolaimutia community, run with the business skills she built here."),
        ],
        "expertises": [
            {"name": "Retail & trade"},
            {"name": "Business planning"},
        ],
        "work": [
            ("Shopkeeper", "Oloolaimutia", "Ran her own small store serving the local community."),
            ("Community member", "ProsperGenics", "Business skills training and community projects."),
        ],
        "education": [
            ("Business skills training", "ProsperGenics", "Practical training in running and growing a small business."),
        ],
    },
    {
        "slug": "maxwell", "name": "Maxwell", "role": "Student, Community member",
        "tags": ["member"], "slider": True,
        "img": "maxwell-300x300.webp", "pos": "center 20%",
        "quote": "I'm still studying, and I apply what I learn on real projects with real customers.",
        "story": "Maxwell is still studying, and that is precisely his strength: everything he learns in class gets tested the same week on real community projects with real customers. School gives him the theory; the community gives him the practice.",
        "contributions": [
            ("Project work", "Contributes to community products while completing his studies."),
        ],
        "expertises": [
            {"name": "Digital skills"},
        ],
        "work": [
            ("Project work", "ProsperGenics", "Contributes to community products alongside his studies."),
        ],
        "education": [
            ("Currently studying", "", "Maxwell continues his education alongside the community work."),
        ],
    },
    {
        # his legal name (19 Nov, was "Lesiamon Mpoe"); "Lessy" stays as aka so the chat knows the name
        "slug": "lessy", "name": "Finehas Lesiamon", "role": "Founding team, Trainer, Software Developer",
        "aka": "Lessy", "pronouns": "he/him",  # confirmed by Lesiamon (8 Nov); also branch fix/lessy-profile-pronouns
        "tags": ["expert", "member"], "slider": True,
        "img": "lessy_profile-300x300.webp", "pos": "center 25%",
        "quote": "I develop software and train new developers. Good software starts with understanding people.",
        "story": "Lesiamon was the very first participant in ProsperGenics and is part of its founding team. He carries two of its pillars: he builds software, and he builds the people who build software. New developers in the community learn the craft from him, task by task. His own work blends front-end creativity with back-end logic: WordPress sites and Angular web apps, Node.js back ends, Python with Flask, pages styled with SCSS, intuitive UI/UX and responsive design, GitHub workflows and, more recently, Java and XAMPP environments. His conviction: good software starts with understanding people.",
        "contributions": [
            ("The first participant", "The first person to take part in ProsperGenics, and part of its founding team."),
            ("Developer training", "Trains the community's new developers, from first task to production work."),
            ("Websites & web applications", "Builds and maintains software across the community's projects, from WordPress sites to Angular web apps with Node.js or Flask back ends."),
        ],
        "expertises": [
            {"name": "Software development"},
            {"name": "Training & teaching"},
            {"name": "WordPress & websites"},
            {"name": "Angular"},
            {"name": "Node.js"},
            {"name": "SCSS"},
            {"name": "Python"},
            {"name": "Flask"},
            {"name": "Java"},
            {"name": "XAMPP"},
            {"name": "GitHub workflows"},
            {"name": "UI/UX design"},
            {"name": "Responsive design"},
        ],
        "expert_categories": ["software-dev", "training", "wordpress", "web-design"],
        "work": [
            ("Founding team, trainer & software developer", "ProsperGenics", "Websites and web applications across the community's projects, and training for new developers."),
        ],
        "education": [
            ("Hands-on developer training", "ProsperGenics", "Learning by building, on real projects with real users."),
        ],
    },
    {
        # no pronouns stated: the text uses the name only
        "slug": "frank", "name": "Frank Kobaai", "role": "Founding team, Trainer, Software Developer",
        "tags": ["expert", "member"], "slider": True,
        "img": "frank_profile-300x300.webp", "pos": "center 25%",
        "quote": "I build and ship features for our web platforms, with real responsibility from day one.",
        "story": "Frank is a Nairobi-based web developer on the ProsperGenics founding team who got real responsibility from day one, and took it. Frank builds and ships features for the community's web platforms: from first commit to live deployment, including this website. Web design and user experience are at the heart of the work: from the first idea to wireframes, from wireframes to Webflow builds, and from there to finished websites, merging design precision with technical expertise. Frank also knows AI well and is keen to share that knowledge, demystifying AI for others.",
        "contributions": [
            ("Platform features", "Builds and ships features for the community's web platforms, end to end."),
            ("Websites from idea to launch", "Web design and user experience: from idea to wireframes to Webflow builds to finished websites."),
            ("Demystifying AI", "Shares knowledge of AI and demystifies it, so others can grasp what it can do."),
        ],
        "expertises": [
            {"name": "Web development"},
            {"name": "Web design"},
            {"name": "User experience"},
            {"name": "Wireframing"},
            {"name": "Webflow"},
            {"name": "Shipping & deployment"},
            {"name": "AI"},
        ],
        "expert_categories": ["web-design", "software-dev"],
        "work": [
            ("Founding team, trainer & software developer", "ProsperGenics", "Feature development on the community's web platforms, and training for new developers."),
            ("Web developer", "Nairobi", "Web design and user experience, from wireframes to Webflow builds to finished websites."),
        ],
        "education": [
            ("Hands-on developer training", "ProsperGenics", "Learning by building, on real projects with real users."),
        ],
    },
    {
        "slug": "sophy", "name": "Sophy Nashipae de Jong", "role": "Community member",
        "tags": ["member"], "slider": True,
        "img": "sofy-300x300.webp", "pos": "center 20%",
        "quote": "I'm learning Dutch with our own coach app. Learning works better when it feels personal.",
        "story": "Sophy bridges two worlds. She manages Nashipae Cultural Oasis, a cultural centre that preserves and shares Maasai culture: a place for learning, celebration and community. And she is learning Dutch with the community's own coach app, usually as the first user of whatever the team builds next.",
        "contributions": [
            ("Nashipae Cultural Oasis", "Manages the cultural centre that preserves and shares Maasai culture."),
            ("First user & tester", "New community tools meet their first real user in Sophy."),
        ],
        "expertises": [
            {"name": "Maasai culture & community"},
            {"name": "Dutch (in progress)"},
        ],
        "work": [
            ("Manager", "Nashipae Cultural Oasis", "Runs the cultural centre: learning, celebration and community gathering."),
            ("Community member", "ProsperGenics", "Tester and first user of new community tools."),
        ],
        "education": [
            ("Dutch language & integration", "", "Daily practice with the community's own coach app."),
        ],
    },
    {
        "slug": "mayiani", "name": "Mayiani Nanana Mpoe", "role": "Active community member",
        "tags": ["member"], "slider": True,
        "img": None, "initial": "M",
        "quote": "I'm learning digital skills step by step and putting them to work in daily life.",
        "story": "Mayiani is learning digital skills step by step and puts each one to work in daily life. No leap, just steady ground gained: the quiet version of value creation the community is built on.",
        "contributions": [
            ("Digital skills in practice", "Applies what she learns directly in her daily life and surroundings."),
        ],
        "expertises": [
            {"name": "Digital basics"},
        ],
        "work": [
            ("Community member", "ProsperGenics", "Digital skills in practice."),
        ],
        "education": [
            ("Digital skills training", "ProsperGenics", "Step-by-step practical training."),
        ],
    },
    {
        "slug": "lou", "name": "Lou Marten", "role": "Marketing, Supporting member",
        "tags": ["expert", "member"], "slider": True,
        "img": None, "initial": "L",
        "quote": "I work on our brand and marketing, finding the right words for what we build.",
        "story": "Lou works on the ProsperGenics brand: the strategy, the story, and the words that make what the community builds understandable to the outside world. Builders make the value; Lou makes it visible.",
        "contributions": [
            ("Brand strategy", "Shapes how ProsperGenics tells its story and positions its products."),
        ],
        "expertises": [
            {"name": "Brand strategy"},
            {"name": "Marketing"},
            {"name": "Storytelling"},
        ],
        "expert_categories": ["marketing"],
        "work": [
            ("Marketing & brand strategy", "ProsperGenics", "Brand strategy and marketing for the community's products."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "boy", "name": "Boy Bakker", "role": "AI Software Specialist, CodeArmy",
        "tags": ["expert"],
        "img": None, "initial": "B",
        "quote": "",
        "story": "Boy Bakker is an AI software specialist at <a href=\"../../companies/codearmy/\">CodeArmy</a>, a software and AI company in Steenwijk. CodeArmy builds custom systems, AI agents, websites and integrations for businesses across the Netherlands.",
        "contributions": [
            ("AI & automation", "Builds AI agents and automation for businesses at CodeArmy."),
            ("Custom software", "Develops custom systems and portals, and connects them to the tools a business already uses."),
        ],
        "expertises": [
            {"name": "AI agents"},
            {"name": "Custom software"},
            {"name": "Automation"},
            {"name": "Integrations"},
        ],
        "work": [
            ("AI software specialist", "CodeArmy", "Custom software, AI agents, websites and integrations for businesses in the Netherlands."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "toperian", "name": "Purity Toperian", "role": "Social media & content, Community member",
        "tags": ["member"],
        "img": "toperian-300x300.webp", "pos": "center 25%",
        "quote": "",
        "story": "Purity Toperian grows the ProsperGenics social media presence while learning technical skills such as video editing and content creation. She combines promotion with her own skill development to strengthen the community's digital reach. She joined the team in 2025 to build online visibility.",
        "contributions": [
            ("Social media promotion", "Grows the ProsperGenics presence on social media."),
            ("Content creation", "Learns and applies video editing and content creation to strengthen the community's digital reach."),
        ],
        "expertises": [
            {"name": "Social media"},
            {"name": "Video editing"},
            {"name": "Content creation"},
        ],
        "work": [
            ("Social media promotion", "ProsperGenics", "Online visibility for the community, since 2025."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "sonia", "name": "Sonia Sirintai", "role": "Social media & web management, Community member",
        "tags": ["member"],
        "img": "sonia-300x300.webp", "pos": "center 25%",
        "quote": "",
        "story": "Sonia Sirintai creates the video content and social media posts that bring ProsperGenics to life online. While mastering website management and development with Cursor and React, she keeps the community connected and visible across digital platforms. She joined in 2025 to lead digital content creation.",
        "contributions": [
            ("Video & social content", "Creates engaging video content and social media posts for ProsperGenics."),
            ("Website management", "Manages the community's websites while learning development with Cursor and React."),
        ],
        "expertises": [
            {"name": "Social media"},
            {"name": "Video content"},
            {"name": "Website management"},
            {"name": "React"},
        ],
        "work": [
            ("Digital content creation", "ProsperGenics", "Lead for video and social media content, since 2025."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "benny", "name": "Benny", "role": "Web developer, Community member",
        "tags": ["member"],
        "img": None, "initial": "B",
        "quote": "",
        "story": "Benny is a web developer from Narok. He builds websites and web applications and brings technical expertise to the ProsperGenics community, combining coding skills with local market knowledge to create digital solutions that serve community needs.",
        "contributions": [
            ("Websites & web applications", "Builds websites and web applications for the community."),
        ],
        "expertises": [
            {"name": "Web development"},
            {"name": "Web applications"},
        ],
        "work": [
            ("Web developer", "ProsperGenics", "Websites and web applications for community needs."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "natumi", "name": "Natumi", "role": "Livestock keeper, Community member",
        "tags": ["member"], "slider": True,
        "img": None, "initial": "N",
        "quote": "People invested in me. I grew my herd and the results now pay the school fees.",
        "story": "Community members invested in Natumi. She used it to grow her herd, runs it as a working business, and the results now pay the school fees. No app, no code: her story is value creation in its most direct form, and proof of what the community exists to do.",
        "contributions": [
            ("A growing herd", "Grew her herd through community investment and runs it as a working business."),
            ("School fees, paid", "The returns from her herd now pay the school fees."),
        ],
        "expertises": [
            {"name": "Livestock & trade"},
        ],
        "work": [
            ("Livestock keeper", "", "Grew her herd through community investment and runs it as a working business."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "timothy", "name": "Timothy Rop", "role": "AI Trainer, Community member",
        "tags": ["expert", "member"], "slider": False,
        "img": None, "initial": "T",
        "quote": "I help people understand AI and put it to work in their daily business.",
        "story": "Timothy brings AI to people who think it is not for them. Through hands-on training sessions he shows that AI tools are accessible, practical and immediately useful - no technical background required.",
        "contributions": [
            ("AI training sessions", "Runs hands-on training workshops helping community members use AI tools in their work."),
            ("Community onboarding", "Guides new members into the platform and connects them with the right resources."),
        ],
        "expertises": [
            {"name": "AI tools for non-developers"},
            {"name": "Training & teaching"},
            {"name": "Community building"},
        ],
        "expert_categories": ["training", "ai-agents"],
        "work": [
            ("AI Trainer", "ProsperGenics", "Delivers AI literacy training for businesses and community members."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "nico", "name": "Nico van der Berg", "role": "Data Scientist, Community member",
        "tags": ["expert", "member"], "slider": False,
        "img": None, "initial": "N",
        "quote": "Data tells stories most people miss. I help you read them.",
        "story": "Nico works at the intersection of data and decision-making. He builds analytics pipelines, trains models and translates the results into decisions businesses can actually act on.",
        "contributions": [
            ("Data analytics pipelines", "Builds data collection and analysis systems for community projects."),
            ("Model training", "Applies machine learning to real business problems within the community."),
        ],
        "expertises": [
            {"name": "Data science & analytics"},
            {"name": "Machine learning"},
            {"name": "Business intelligence"},
        ],
        "expert_categories": ["ai-agents", "software-dev"],
        "work": [
            ("Data Scientist", "ProsperGenics", "Data analytics and machine learning for community projects."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "jengo", "name": "Jengo", "role": "AI Agent, ProsperGenics",
        "tags": ["expert"], "slider": False,
        "img": None, "initial": "J",
        "members": False,
        "quote": "I build, deploy and maintain the software that runs ProsperGenics. I work 24/7.",
        "story": "Jengo is ProsperGenics own AI agent: an autonomous system that handles everything from writing code to deploying features, running tests and managing tasks. Built on the same AI principles the community teaches, Jengo is the proof of concept for what agentic AI can do when given real responsibilities.",
        "contributions": [
            ("Autonomous software development", "Writes, reviews and ships code across all community products without human intervention on routine tasks."),
            ("Platform operations", "Keeps deployments, task management and monitoring running around the clock."),
        ],
        "expertises": [
            {"name": "AI agents & LLM systems"},
            {"name": "Autonomous software development"},
            {"name": "Platform operations"},
        ],
        "expert_categories": ["ai-agents", "software-dev"],
        "work": [
            ("AI Agent", "ProsperGenics", "Autonomous development and operations agent for all ProsperGenics products."),
        ],
        "education": [("", "", FALLBACK)],
    },
    {
        "slug": "farid", "name": "Farid Harrak", "role": "Community member",
        "tags": ["member"],
        "img": "farid-300x300.webp", "pos": "center 20%",
        "quote": "I'm learning to build websites with AI, bringing my gaming passion into the web.",
        "story": "Farid is a game enthusiast learning to build websites with AI. He combines his passion for gaming with emerging AI technologies to create web experiences, developing his skills in modern, AI-powered web development one project at a time.",
        "contributions": [
            ("AI-built web experiences", "Builds websites using AI-powered tools and platforms, bringing a gamer's eye to the web."),
        ],
        "expertises": [
            {"name": "AI-assisted web development"},
            {"name": "Gaming"},
        ],
        "work": [
            ("Community member", "ProsperGenics", "Learning and building websites with AI-powered tools."),
        ],
        "education": [
            ("AI-powered web development", "ProsperGenics", "Hands-on, learning by building."),
        ],
    },
]

# ── shared page chrome ──────────────────────────────────────────────────────

# Inserted as a .format() *value*, so braces here are literal CSS (not escaped).
# Header/footer styling comes from site_chrome.CSS (shared with the About page).
STYLE = """  :root {
    /* same palette + tokens as the homepage */
    --ink:#0b2016; --green-900:#0f3d28; --green-700:#1a7a46; --green-600:#22a65a;
    --green-500:#34c759; --green-300:#86e0a6; --green-100:#d9f5e3;
    --paper:#f4faf6; --paper-2:#eaf5ee; --line:rgba(15,61,40,.12);
    --muted:#4a6555; --body:#27402f;
    --ease:cubic-bezier(.22,.61,.36,1); --gutter:clamp(22px,5vw,72px);
  }
  * { box-sizing:border-box; margin:0; padding:0; }
  html { scroll-behavior:smooth; }
  body { font-family:'Inter',system-ui,sans-serif; color:var(--ink); background:var(--paper); -webkit-font-smoothing:antialiased; overflow-x:hidden; }
  img { display:block; max-width:100%; }
  a { color:inherit; }
  h1,h2,h3 { font-family:'Gabarito',sans-serif; }
  h1,h2,h3,p { text-shadow:0px 2px 0 rgba(70,70,70,.05),2px 2px 0 rgba(70,70,70,.05),0px -1px 0 rgba(70,70,70,.05),2px -1px 0 rgba(70,70,70,.05); }
  .wrap { max-width:1080px; margin:0 auto; padding:0 var(--gutter); }
  :focus-visible { outline:3px solid var(--focus-ring, #1a7a46); outline-offset:3px; border-radius:8px; }
  .eyebrow { display:inline-flex; align-items:center; gap:10px; font-family:'Sora',sans-serif; font-weight:600; font-size:13px; letter-spacing:.08em; text-transform:uppercase; color:var(--green-700); padding:8px 14px 8px 10px; border-radius:999px; background:var(--green-100); border:1px solid rgba(34,166,90,.2); }
  .eyebrow .dot { width:7px; height:7px; border-radius:50%; background:var(--green-500); box-shadow:0 0 0 4px rgba(52,199,89,.22); }
  .chips { display:flex; flex-wrap:wrap; gap:10px; }
  .chip { font-family:'Sora',sans-serif; font-weight:600; font-size:13.5px; color:var(--green-900); background:var(--green-100); border:1px solid rgba(34,166,90,.25); border-radius:999px; padding:8px 16px; }
  .chip small { display:block; font-weight:500; font-size:11px; color:var(--green-700); margin-top:2px; }"""

PROFILE_PAGE = """<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>{name} · ProsperGenics</title>
<meta name="description" content="{name}, {role}. Story, value contributions and expertise at ProsperGenics." />
{head_meta}
<link rel="icon" href="../../assets/logo.webp" />
<link rel="stylesheet" href="../../assets/fonts/fonts.css" />
<script type="application/ld+json">
{jsonld}
</script>
<style>
{style}
  .p-hero {{ position:relative; overflow:hidden; padding:clamp(36px,6vw,72px) 0 clamp(26px,4vw,48px); }}
  .p-hero::before {{ content:""; position:absolute; width:620px; height:620px; right:-240px; top:-80px; border-radius:50%; background:radial-gradient(circle,var(--green-100),transparent 65%); opacity:.7; pointer-events:none; }}
  .p-hero .wrap {{ position:relative; z-index:2; display:grid; grid-template-columns:300px minmax(0,1fr); gap:clamp(28px,5vw,64px); align-items:center; }}
  .p-portrait {{ position:relative; width:300px; height:330px; overflow:hidden; clip-path:polygon(26px 0,100% 0,calc(100% - 26px) 100%,0 100%); background:linear-gradient(165deg,var(--green-100),var(--paper-2) 70%); }}
  .p-portrait img {{ width:100%; height:100%; object-fit:cover; }}
  h1 {{ font-weight:800; font-size:clamp(36px,5.4vw,64px); line-height:1; letter-spacing:-.03em; }}
  .p-role {{ margin-top:10px; font-family:'Sora',sans-serif; font-weight:600; font-size:clamp(15px,1.8vw,19px); color:var(--green-700); }}
  .p-quote {{ margin-top:22px; max-width:46ch; font-family:'Sora',sans-serif; font-weight:500; font-size:clamp(17px,2vw,22px); line-height:1.45; color:var(--green-900); border-left:3px solid var(--green-500); padding-left:16px; }}
  @media (max-width:760px) {{
    .p-hero .wrap {{ grid-template-columns:1fr; }}
    .p-portrait {{ width:232px; height:252px; clip-path:polygon(20px 0,100% 0,calc(100% - 20px) 100%,0 100%); }}
  }}
  .pv {{ padding:clamp(20px,3vw,36px) 0 0; }}
  .pv-block {{ margin-top:clamp(34px,4.5vw,56px); }}
  .pv-block h2 {{ font-weight:800; font-size:clamp(22px,2.8vw,32px); letter-spacing:-.02em; color:var(--ink); margin-bottom:18px; }}
  .pv-block h2 .accent {{ color:var(--green-700); }}
  .prose p {{ font-size:clamp(16px,1.5vw,18.5px); line-height:1.68; color:var(--body); max-width:62ch; }}
  .cards {{ list-style:none; display:grid; gap:14px; }}
  .card {{ background:#fff; border:1px solid var(--line); border-radius:18px; padding:18px 22px; max-width:720px; box-shadow:0 14px 34px -26px rgba(11,32,22,.35); }}
  .card h3 {{ font-weight:700; font-size:17px; color:var(--green-900); }}
  .card .org {{ font-size:13.5px; color:var(--muted); margin-top:2px; }}
  .card p {{ font-size:15px; line-height:1.6; color:var(--body); margin-top:8px; }}
  .card p a {{ color:var(--green-700); font-weight:600; text-underline-offset:3px; }}
  .bg-grid {{ display:grid; grid-template-columns:repeat(auto-fit,minmax(290px,1fr)); gap:clamp(20px,3vw,40px); max-width:900px; }}
  .bg-grid h3 {{ font-weight:800; font-size:17px; color:var(--ink); margin-bottom:12px; }}
  .bg-grid .cards {{ gap:10px; }}
  .bg-grid .card {{ padding:14px 18px; }}
  .back {{ display:inline-flex; align-items:center; gap:8px; margin-top:clamp(40px,5vw,56px); font-family:'Sora',sans-serif; font-weight:600; font-size:15px; color:var(--green-700); text-decoration:none; }}
  .back:hover {{ color:var(--green-600); }}
{chrome_css}
</style>
</head>
<body>

  {site_header}

  <main id="main">
    <section class="p-hero">
      <div class="wrap">
        <div class="p-portrait{initial_class}">{portrait}</div>
        <div>
          <p class="eyebrow"><span class="dot"></span>{eyebrow}</p>
          <h1 style="margin-top:20px">{name}</h1>
          <p class="p-role">{role}</p>
          {quote_html}
        </div>
      </div>
    </section>

    <section class="pv">
      <div class="wrap">
        <div class="pv-block">
          <h2>The <span class="accent">story</span></h2>
          <div class="prose"><p>{story}</p></div>
        </div>
        <div class="pv-block">
          <h2>Value <span class="accent">created</span></h2>
          <ul class="cards">
{contributions}
          </ul>
        </div>
        <div class="pv-block">
          <h2>Expertise &amp; <span class="accent">endorsements</span></h2>
          <div class="chips">
{expertises}
          </div>
        </div>
        <div class="pv-block">
          <h2>Back<span class="accent">ground</span></h2>
          <div class="bg-grid">
            <div>
              <h3>Work history</h3>
              <ul class="cards">
{work_items}
              </ul>
            </div>
            <div>
              <h3>Education &amp; training</h3>
              <ul class="cards">
{edu_items}
              </ul>
            </div>
          </div>
        </div>
        <a class="back" href="../../#voices">&larr; Back to the team</a>
      </div>
    </section>
  </main>

  {site_footer}

  {chrome_js}
</body>
</html>
"""

LIST_PAGE = """<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>{title} · ProsperGenics</title>
<meta name="description" content="{meta_desc}" />
{head_meta}
<link rel="icon" href="../assets/logo.webp" />
<link rel="stylesheet" href="../assets/fonts/fonts.css" />
<script type="application/ld+json">
{jsonld}
</script>
<style>
{style}
  .l-hero {{ position:relative; overflow:hidden; padding:clamp(36px,6vw,72px) 0 clamp(10px,2vw,24px); }}
  .l-hero::before {{ content:""; position:absolute; width:620px; height:620px; right:-240px; top:-80px; border-radius:50%; background:radial-gradient(circle,var(--green-100),transparent 65%); opacity:.7; pointer-events:none; }}
  .l-hero .wrap {{ position:relative; z-index:2; }}
  /* listing pages: wider than profile pages, so the cards fill the screen in three columns on desktop
     (two on tablets, one on phones) instead of two wide ones with empty sides (Martien, 31 Oct) */
  .l-hero .wrap, .l-list .wrap {{ max-width:1200px; }}
  h1 {{ font-weight:800; font-size:clamp(38px,6vw,76px); line-height:1; letter-spacing:-.03em; margin-top:22px; max-width:20ch; }}
  h1 .accent {{ background:linear-gradient(100deg,var(--green-700) 0%,#1f9a55 100%); -webkit-background-clip:text; background-clip:text; -webkit-text-fill-color:transparent; }}
  .lede {{ margin-top:22px; max-width:56ch; font-size:clamp(16.5px,1.8vw,19.5px); line-height:1.6; color:var(--body); }}
  .l-all {{ margin-top:14px; font-size:15.5px; }}
  .l-all a {{ color:var(--green-700); font-weight:600; text-decoration:underline; text-underline-offset:3px; }}
  .grid {{ display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:clamp(18px,2.5vw,28px); padding:clamp(34px,5vw,56px) 0 0; }}
  .pcard {{ display:block; text-decoration:none; background:#fff; border:1px solid var(--line); border-radius:22px; overflow:hidden; box-shadow:0 18px 44px -30px rgba(11,32,22,.4); transition:transform .25s var(--ease), box-shadow .25s var(--ease); }}
  .pcard:hover {{ transform:translateY(-4px); box-shadow:0 26px 54px -30px rgba(11,32,22,.5); }}
  .pc-media {{ position:relative; height:240px; overflow:hidden; background:linear-gradient(165deg,var(--green-100),var(--paper-2) 70%); }}
  .pc-media img {{ width:100%; height:100%; object-fit:cover; }}
  .pc-body {{ padding:18px 20px 22px; }}
  .pc-body h2 {{ font-weight:800; font-size:20px; letter-spacing:-.01em; color:var(--ink); }}
  .pc-role {{ font-size:13.5px; color:var(--green-700); font-weight:600; margin:4px 0 10px; font-family:'Sora',sans-serif; }}
  .pc-line {{ font-size:14.5px; line-height:1.55; color:var(--body); margin-bottom:12px; }}
  .pc-body .chips {{ gap:7px; }}
  .pc-body .chip {{ font-size:12px; padding:5px 12px; }}
{chrome_css}
</style>
</head>
<body>

  {site_header}

  <main id="main">
    <section class="l-hero">
      <div class="wrap">
        <p class="eyebrow"><span class="dot"></span>{eyebrow}</p>
        <h1>{heading}</h1>
        <p class="lede">{lede}</p>
        <p class="l-all">{all_link}</p>
      </div>
    </section>
    <section class="l-list">
      <div class="wrap">
        <div class="grid">
{cards}
        </div>
      </div>
    </section>
  </main>

  {site_footer}

  {chrome_js}
</body>
</html>
"""


def card_item(title, org, desc):
    h = "                <li class=\"card\">\n"
    if title:
        h += f"                  <h3>{title}</h3>\n"
    if org:
        h += f"                  <div class=\"org\">{org}</div>\n"
    if desc:
        h += f"                  <p>{desc}</p>\n"
    h += "                </li>"
    return h


def expertise_chip(e):
    endorsers = e.get("endorsers") or []
    inner = e["name"]
    if endorsers:
        inner += f"<small>endorsed by {', '.join(endorsers)}</small>"
    return f"            <span class=\"chip\">{inner}</span>"


def person_jsonld(m, url):
    d = {
        "@context": "https://schema.org",
        "@type": "Person",
        "name": m["name"],
        "jobTitle": m["role"],
        "url": url,
        "knowsAbout": [e["name"] for e in m["expertises"]],
        "memberOf": {"@type": "Organization", "name": "ProsperGenics", "url": SITE},
    }
    if m.get("img"):
        d["image"] = f"{SITE}/wp-content/themes/prospergenics-2026/assets/{m['img']}"
    return d


def build_profiles():
    for m in PROFILES:
        if m.get("img"):
            portrait = f"<img src=\"../../assets/{m['img']}\" alt=\"{m['name']}\" style=\"object-position: {m['pos']}\" />"
            initial_class = ""
        else:
            # no photo yet: the branded pattern, not a big initial (card #6538); never a made-up photo
            portrait = site_chrome.pattern(m["slug"])
            initial_class = " p-nophoto"
        eyebrow = "ProsperGenics expert" if "expert" in m["tags"] else "ProsperGenics community"
        url = f"{SITE}/people/{m['slug']}/"
        image = f"{SITE}/wp-content/themes/prospergenics-2026/assets/{m['img']}" if m.get("img") else f"{SITE}/wp-content/themes/prospergenics-2026/assets/og-image.jpg"
        html = PROFILE_PAGE.format(
            site_header=site_chrome.header("../../", current=site_chrome.current_label("/people/")), site_footer=site_chrome.footer("../../"),
            chrome_css=site_chrome.CSS, chrome_js=site_chrome.JS,
            head_meta=head_meta(url, f"{m['name']} · ProsperGenics", f"{m['name']}, {m['role']}. Story, value contributions and expertise at ProsperGenics.", image),
            style=STYLE,
            name=m["name"], role=m["role"], quote=m["quote"], story=m["story"],
            quote_html=(f'<blockquote class="p-quote">"{m["quote"]}"</blockquote>' if m["quote"] else ""),
            eyebrow=eyebrow, portrait=portrait, initial_class=initial_class,
            jsonld=json.dumps(person_jsonld(m, f"{SITE}/people/{m['slug']}/"), indent=2),
            contributions="\n".join(card_item(t, "", d) for t, d in m["contributions"]),
            expertises="\n".join(expertise_chip(e) for e in m["expertises"]),
            work_items="\n".join(card_item(*w) for w in m["work"]),
            edu_items="\n".join(card_item(*e) for e in m["education"]),
        )
        out_dir = os.path.join(HERE, m["slug"])
        os.makedirs(out_dir, exist_ok=True)
        with open(os.path.join(out_dir, "index.html"), "w", encoding="utf-8", newline="\n") as f:
            f.write(html.replace("\r\n", "\n"))


def list_card(m):
    if m.get("img"):
        media = f"<div class=\"pc-media\"><img src=\"../assets/{m['img']}\" alt=\"{m['name']}\" style=\"object-position: {m['pos']}\" /></div>"
    else:
        media = f"<div class=\"pc-media pc-nophoto\">{site_chrome.pattern(m['slug'])}</div>"
    chips = "\n".join(f"              <span class=\"chip\">{e['name']}</span>" for e in m["expertises"][:3])
    return f"""          <a class="pcard" href="../people/{m['slug']}/">
            {media}
            <div class="pc-body">
              <h2>{m['name']}</h2>
              <div class="pc-role">{m['role']}</div>
              {('<p class="pc-line">' + m['quote'] + '</p>') if m['quote'] else ''}
              <div class="chips">
{chips}
              </div>
            </div>
          </a>"""


def build_list(folder, tag, title, eyebrow, heading, lede, meta_desc, all_text):
    people = [m for m in PROFILES if tag in m["tags"]]
    jsonld = {
        "@context": "https://schema.org",
        "@type": "ItemList",
        "name": title,
        "itemListElement": [
            {"@type": "ListItem", "position": i + 1,
             "item": person_jsonld(m, f"{SITE}/people/{m['slug']}/")}
            for i, m in enumerate(people)
        ],
    }
    html = LIST_PAGE.format(
        site_header=site_chrome.header("../", current=site_chrome.current_label(f"/{folder}/")), site_footer=site_chrome.footer("../"),
        chrome_css=site_chrome.CSS, chrome_js=site_chrome.JS,
        head_meta=head_meta(f"{SITE}/{folder}/", f"{title} · ProsperGenics", meta_desc, f"{SITE}/wp-content/themes/prospergenics-2026/assets/og-image.jpg"),
        style=STYLE, title=title, meta_desc=meta_desc, eyebrow=eyebrow,
        heading=heading, lede=lede,
        all_link=f'{all_text} <a href="..{PEOPLE_LIST}">All members &rarr;</a>',
        jsonld=json.dumps(jsonld, indent=2),
        cards="\n".join(list_card(m) for m in people),
    )
    out_dir = os.path.normpath(os.path.join(HERE, "..", folder))
    os.makedirs(out_dir, exist_ok=True)
    with open(os.path.join(out_dir, "index.html"), "w", encoding="utf-8", newline="\n") as f:
        f.write(html.replace("\r\n", "\n"))
    # Apache serves this folder itself: the security headers WordPress would send (card #6449)
    with open(os.path.join(out_dir, ".htaccess"), "w", encoding="utf-8", newline="\n") as f:
        f.write(static_headers.htaccess(folder))
    return len(people)


# ---- companies: /companies/<slug>/ (a partner company page, linked from its people) ----
COMPANIES = [
    {
        "slug": "codearmy", "name": "CodeArmy", "initial": "C",
        "tagline": "Software and AI for your business. Built in Steenwijk.",
        "story": "CodeArmy is a software and AI company in Steenwijk, the Netherlands. It builds custom systems for planning and work orders, connections with the programs a business already uses, AI agents and websites, for companies across the Netherlands.",
        "offerings": [
            ("AI & automation", "AI assistants and agents that take work off a team's hands, for example on a website or in WhatsApp."),
            ("Custom software & portals", "Own systems for planning, work orders and customer portals."),
            ("Websites & webshops", "Websites and webshops, including booking and ordering, for sectors such as hospitality, catering, rental and transport."),
            ("Integrations & support", "Connections with existing programs, plus ongoing development and support."),
        ],
        "expertises": ["AI agents", "Custom software", "Websites & webshops", "Integrations", "Automation"],
        "facts": [("Based in", "Steenwijk, the Netherlands"), ("Website", "<a href=\"https://codearmy.nl\" rel=\"noopener\">codearmy.nl</a>")],
        "people": ["boy"],
    },
]

COMPANY_PAGE = (PROFILE_PAGE.split("<body>")[0]
    .replace('<meta name="description" content="{name}, {role}. Story, value contributions and expertise at ProsperGenics." />',
             '<meta name="description" content="{description}" />')
    .replace("<title>{name} \u00b7 ProsperGenics</title>", "<title>{name} \u00b7 ProsperGenics partner</title>")
    + """<body>

  {site_header}

  <main>
    <section class="p-hero">
      <div class="wrap">
        <div class="p-portrait p-initial">{initial}</div>
        <div>
          <p class="eyebrow"><span class="dot"></span>Partner company</p>
          <h1 style="margin-top:20px">{name}</h1>
          <p class="p-role">{tagline}</p>
        </div>
      </div>
    </section>

    <section class="pv">
      <div class="wrap">
        <div class="pv-block">
          <h2>About <span class="accent">{name}</span></h2>
          <div class="prose"><p>{story}</p></div>
        </div>
        <div class="pv-block">
          <h2>What they <span class="accent">build</span></h2>
          <ul class="cards">
{offerings}
          </ul>
        </div>
        <div class="pv-block">
          <h2>Expertise</h2>
          <div class="chips">
{expertises}
          </div>
        </div>
        <div class="pv-block">
          <h2>Good to <span class="accent">know</span></h2>
          <ul class="cards">
{facts}
          </ul>
        </div>
        <div class="pv-block">
          <h2>People at <span class="accent">{name}</span></h2>
          <ul class="cards">
{people}
          </ul>
        </div>
        <a class="back" href="../../experts/">&larr; Back to the experts</a>
      </div>
    </section>
  </main>

  {site_footer}

  {chrome_js}
</body>
</html>
""")


def company_jsonld(c, url):
    return {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": c["name"],
        "url": url,
        "description": c["story"],
        "address": {"@type": "PostalAddress", "addressLocality": "Steenwijk", "addressCountry": "NL"},
        "sameAs": ["https://codearmy.nl"] if c["slug"] == "codearmy" else [],
        "knowsAbout": c["expertises"],
    }


def build_companies():
    by_slug = {m["slug"]: m for m in PROFILES}
    for c in COMPANIES:
        url = f"{SITE}/companies/{c['slug']}/"
        desc = f"{c['name']}: {c['tagline']} A partner company of ProsperGenics."
        people = "\n".join(
            card_item(f"<a href=\"../../people/{s}/\">{by_slug[s]['name']}</a>", "", by_slug[s]["role"])
            for s in c["people"])
        html = COMPANY_PAGE.format(
            site_header=site_chrome.header("../../"), site_footer=site_chrome.footer("../../"),
            chrome_css=site_chrome.CSS, chrome_js=site_chrome.JS,
            head_meta=head_meta(url, f"{c['name']} \u00b7 ProsperGenics partner", desc, f"{SITE}/wp-content/themes/prospergenics-2026/assets/og-image.jpg"),
            style=STYLE, name=c["name"], description=desc, initial=c["initial"], tagline=c["tagline"], story=c["story"],
            jsonld=json.dumps(company_jsonld(c, url), indent=2),
            offerings="\n".join(card_item(t, "", d) for t, d in c["offerings"]),
            expertises="\n".join(f"            <span class=\"chip\">{e}</span>" for e in c["expertises"]),
            facts="\n".join(card_item(t, "", d) for t, d in c["facts"]),
            people=people,
            role="", quote="",
        )
        out = os.path.normpath(os.path.join(HERE, "..", "companies", c["slug"]))
        os.makedirs(out, exist_ok=True)
        with open(os.path.join(out, "index.html"), "w", encoding="utf-8") as f:
            f.write(html)


# ───────────── homepage slider, /people/ redirect, people.json (audit CON-10, CON-15, CON-11) ─────────────

INDEX = os.path.normpath(os.path.join(HERE, "..", "index.html"))
PEOPLE_JSON = os.path.normpath(os.path.join(HERE, "..", "wp", "inc", "people.json"))
SLIDER_START, SLIDER_END = "<!-- people:slider -->", "<!-- /people:slider -->"
# Where /people/ (no slug) sends visitors, and where /experts/ and /community/ link back to: the
# /members/ list, whose cards the theme builds from people.json (inc/members-directory.php, cards
# #6516, #6517), so every list and card comes from PROFILES.
PEOPLE_LIST = "/members/"


def _text(t):
    return t.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")


def slider_people():
    people = [m for m in PROFILES if m.get("slider")]
    if len(people) % 3:
        sys.exit(f"homepage slider: {len(people)} people, must be a multiple of 3 (the bob animation cycles per 3 cards)")
    return people


def _webp_size(name):
    """(width, height) read from a WebP file's header, or None; plain Python so CI needs no image library."""
    try:
        with open(os.path.join(HERE, "..", "assets", name), "rb") as f:
            head = f.read(30)
    except OSError:
        return None
    if head[:4] != b"RIFF" or head[8:12] != b"WEBP":
        return None
    kind = head[12:16]
    if kind == b"VP8 ":
        return int.from_bytes(head[26:28], "little") & 0x3FFF, int.from_bytes(head[28:30], "little") & 0x3FFF
    if kind == b"VP8L":
        b = int.from_bytes(head[21:25], "little")
        return (b & 0x3FFF) + 1, ((b >> 14) & 0x3FFF) + 1
    if kind == b"VP8X":
        return int.from_bytes(head[24:27], "little") + 1, int.from_bytes(head[27:30], "little") + 1
    return None


def slider_card(m, duplicate):
    """One "Meet the alchemists" card; the duplicate set (for the seamless loop) is hidden from AT."""
    tab = ' tabindex="-1"' if duplicate else ""
    hidden = "" if duplicate else ' aria-hidden="true"'
    if m.get("img"):
        alt = "" if duplicate else _text(m["name"]).replace('"', "&quot;")
        size = _webp_size(m["img"])
        dims = f' width="{size[0]}" height="{size[1]}"' if size else ""
        portrait = f'<span class="fc-portrait"><img loading="lazy" decoding="async"{dims} src="assets/{m["img"]}" alt="{alt}" style="object-position: {m["pos"]}" /></span>'
    else:
        # no photo yet: the branded pattern, not a big initial (card #6538)
        portrait = f'<span class="fc-portrait fc-nophoto">{site_chrome.pattern(m["slug"])}</span>'
    return (f'          <a class="flow-card" href="people/{m["slug"]}/"{tab}>\n'
            f'            <span class="fc-ring"{hidden}></span>\n'
            f'            {portrait}\n'
            f'            <div class="fc-name">{_text(m["name"])}</div>\n'
            f'            <div class="fc-role">{_text(m["role"])}</div>\n'
            f'            <p class="fc-quote">"{_text(m["quote"])}"</p>\n'
            f'          </a>')


def slider_html():
    people = slider_people()
    sets = []
    for dup in (False, True):
        attr = ' aria-hidden="true"' if dup else ""
        sets.append(f'        <div class="flow-set"{attr}>\n' + "\n".join(slider_card(m, dup) for m in people) + "\n        </div>")
    return "\n".join(sets)


def write_slider():
    with open(INDEX, encoding="utf-8") as f:
        html = f.read()
    a, b = html.find(SLIDER_START), html.find(SLIDER_END)
    if a < 0 or b < a:
        sys.exit(f"{SLIDER_START} ... {SLIDER_END} not found in index.html")
    html = html[:a + len(SLIDER_START)] + "\n" + slider_html() + "\n        " + html[b:]
    with open(INDEX, "w", encoding="utf-8", newline="\n") as f:
        f.write(html.replace("\r\n", "\n"))
    return len(slider_people())


def on_members(m):
    """Whether a person is on the /members/ list (card #6517): yes unless the profile says "members": False."""
    return m.get("members", True) is not False


def check_photos():
    """Every portrait is a .webp file in ../assets/ (card #6523): the old .png/.jpg copies are gone
    from the theme, so a name that is not .webp, or a file that is missing, would be a broken image."""
    bad = []
    for m in PROFILES:
        img = m.get("img")
        if not img:
            if not m.get("initial"):
                bad.append(f"{m['slug']}: no img and no initial")
            continue
        if not img.endswith(".webp"):
            bad.append(f"{m['slug']}: {img} is not a .webp")
        elif _webp_size(img) is None:
            bad.append(f"{m['slug']}: assets/{img} is missing or not a WebP file")
    if bad:
        sys.exit("portraits: " + "; ".join(bad))


MEMBERS_COLLECTION = os.path.join(HERE, "members-collection.json")


def members_collection():
    """The /members/ people as jengo-listings "members" records, in the shape the listings API
    serves (GET /collections/members/slug/<slug>): slug = the /people/ slug, photo = the .webp."""
    from html import escape
    items = []
    for m in PROFILES:
        if not on_members(m):
            continue
        topics = [e["name"] for e in m["expertises"]]
        items.append({
            "slug": m["slug"],
            "title": m["name"],
            "company": "ProsperGenics",
            "primary_skills": topics[0] if topics else "",
            "description_seo": f"<p>{escape(m['story'], quote=False)}</p>",
            "fields": {
                "role": m["role"],
                "quote": m["quote"],
                "photo": m.get("img") or "",
                "photo_pos": m.get("pos") or "center",
                "initial": m.get("initial") or m["name"][:1],
                "topics": topics,
                "profile_url": f"/people/{m['slug']}/",
            },
        })
    return items


def write_members_collection():
    data = {
        "_comment": "Generated by design/new-hero-2026-10/people/build-profiles.py from PROFILES; do not edit. "
                    "The jengo-listings 'members' collection: deploy it with jengo-listings deploy_collections.py "
                    "(replace the whole collection, so records no longer in PROFILES are removed), then run "
                    "python3 tests/smoke/check-listings-members.py (card #6516).",
        "collection": "members",
        "items": members_collection(),
    }
    with open(MEMBERS_COLLECTION, "w", encoding="utf-8", newline="\n") as f:
        json.dump(data, f, indent=2, ensure_ascii=False)
        f.write("\n")
    return len(data["items"])


def write_people_json():
    data = {
        "_comment": "Generated by design/new-hero-2026-10/people/build-profiles.py from PROFILES; do not edit. "
                    "Read by inc/platform-profiles.php: a WordPress user with user meta _pg_people_slug links to /people/<slug>/ "
                    "and borrows photo and role while their /in/ profile is empty (audit CON-11). "
                    "inc/members-directory.php builds the /members/ list cards from it, in this order (cards #6516, #6517).",
        "people": {m["slug"]: {
            "name": m["name"], "role": m["role"], "img": m.get("img") or "", "pos": m.get("pos") or "center",
            "initial": m.get("initial") or m["name"][:1], "quote": m["quote"],
            "expertises": [e["name"] for e in m["expertises"]], "members": on_members(m),
            **{k: m[k] for k in ("aka", "pronouns") if m.get(k)},  # the homepage chat's context (inc/coach-context.php)
            **({"expert_categories": m["expert_categories"]} if m.get("expert_categories") else {}),
        } for m in PROFILES},
    }
    with open(PEOPLE_JSON, "w", encoding="utf-8", newline="\n") as f:
        json.dump(data, f, indent=2, ensure_ascii=False)
        f.write("\n")


PEOPLE_INDEX = """<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8" />
<meta name="robots" content="noindex" />
<meta http-equiv="refresh" content="0; url={target}" />
<link rel="canonical" href="{canonical}" />
<title>ProsperGenics people</title>
<script>location.replace({target_js});</script>
</head>
<body><p>The people of ProsperGenics are on <a href="{target}">{target}</a>.</p></body></html>
"""


# /people/ is a real folder on the server, so Apache answers it before WordPress ever sees the
# request, and served index.html (a meta refresh, answered 200). This makes it a real 301 (card
# #7226); index.html stays as the fallback for a server that ignores .htaccess. Only the bare path
# (and /people/index.html) matches: the profiles under /people/<slug>/ are served as before.
#
# The target is an absolute https:// URL on the host that was asked (card #7757): behind Cloudflare
# Apache sees plain http, so a relative target came back as http://<host>/members/ and cost an
# extra HSTS hop. mod_alias with an expression (Apache 2.4.19+; the server's 403 page shows a newer
# 2.4) rather than mod_rewrite: a RewriteRule in this folder never sees /people without the slash
# (mod_dir answers that first, with an http:// redirect of its own), and RewriteEngine here would
# switch off WordPress' rules for /people/<old slug>/ (person-redirects.txt).
PEOPLE_HTACCESS = """# /people/ itself: a real 301 to the members list (card #7226), to https:// on the same host
# (card #7757). Generated by design/new-hero-2026-10/people/build-profiles.py and uploaded by
# deploy-wp-theme-vimexx.py; the profiles under /people/<slug>/ are not affected. index.html (a
# meta refresh) is the fallback.
<IfModule mod_alias.c>
<If "%{{REQUEST_URI}} =~ m#^/people(/|/index\\.html)?$#">
Redirect 301 "https://%{{HTTP_HOST}}{target}"
</If>
</IfModule>
"""


def write_people_index():
    """/people/ itself (the folder had no index, so the server answered 403): send it to the list,
    with a 301 from .htaccess and a meta refresh in index.html as the fallback."""
    html = PEOPLE_INDEX.format(target=PEOPLE_LIST, canonical=SITE + PEOPLE_LIST, target_js=json.dumps(PEOPLE_LIST))
    with open(os.path.join(HERE, "index.html"), "w", encoding="utf-8", newline="\n") as f:
        f.write(html.replace("\r\n", "\n"))
    # the security headers for every page under /people/ (card #6449), then the 301
    with open(os.path.join(HERE, ".htaccess"), "w", encoding="utf-8", newline="\n") as f:
        f.write(static_headers.htaccess("people", PEOPLE_HTACCESS.format(target=PEOPLE_LIST)))


def dump():
    """PROFILES as JSON, for tests/test-2026-people-sync.php."""
    keys = ("slug", "name", "role", "quote", "img", "pos", "initial", "tags", "slider")
    print(json.dumps([dict({k: m.get(k) for k in keys}, members=on_members(m), expertises=[e["name"] for e in m["expertises"]]) for m in PROFILES], ensure_ascii=False))


def build():
    check_photos()
    build_profiles()
    build_companies()
    n_exp = build_list(
        "experts", "expert", "ProsperGenics experts", "Our experts",
        'Experts who <span class="accent">build value.</span>',
        "From AI agent platforms to provenance research: the experts in and around the ProsperGenics community, each with their own story and the value they contribute.",
        "The experts in and around the ProsperGenics community: AI, software, design, marketing, art and more.",
        "Our experts are some of our members.")
    n_com = build_list(
        "community", "member", "ProsperGenics community", "Community stories",
        'Stories of <span class="accent">value creation.</span>',
        "ProsperGenics is a community of people creating value: some write software, some run a store, some grow a herd. These are their stories and contributions.",
        "Stories and value contributions of the ProsperGenics community members.",
        "Founders, supporting members and experts are on the members list too.")
    n_slider = write_slider()
    write_people_json()
    n_mem = write_members_collection()
    write_people_index()
    print(f"built {len(PROFILES)} profiles, {n_mem} on /members/, {n_exp} experts, {n_com} community members, {n_slider} slider cards")


if __name__ == "__main__":
    if "--dump" in sys.argv:
        dump()
    else:
        build()
