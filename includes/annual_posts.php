<?php
/**
 * DESNY annual publication seeder.
 * Creates one concise, date-specific publication for every day of 2027.
 * Idempotent: stable slugs prevent duplicate rows on repeated cron runs.
 */
function desny_annual_post_text(DateTimeImmutable $date, array $day): array {
    $dow=(int)$date->format('w'); // Sunday = first day of week.
    $dateLabel=$date->format('l, F j');
    $theme=(string)$day['theme'];
    $category=(string)$day['category'];
    $angle=(string)$day['angle'];
    $occasion=trim((string)($day['occasion']??''));
    $hash='#zekpodestiny #desny101';

    if ($occasion !== '') {
        $body = "A day on the calendar is more than a date; it is a chance to understand the story behind a tradition. {$occasion}. The useful habit is to separate documented history, religious belief and later cultural practice. They can overlap, but they are not automatically the same thing. Ask what the earliest sources actually say before repeating a popular explanation. {$hash}";
        return [$theme,$body,$category];
    }

    // Weekly rhythm: Sunday faith, Saturday rest, Friday weekend, weekdays learning.
    if ($dow===0) {
        $texts=[
            "Sunday is a good day to reset your direction. Faith is not only what we say in worship; it is also the standard by which we treat people when nobody is applauding. Take time for God, examine your choices and let conviction shape the week ahead. A quiet, honest conscience is worth more than a loud performance. {$hash}",
            "Before the week begins, make room for God. One useful discipline in reading Scripture is to ask three questions: what does the passage say, what did it mean in its context, and what should it change in my conduct? That simple separation helps us avoid forcing a text to say what we already want. {$hash}",
            "A new week deserves more than a new to-do list. Pause, pray and examine your priorities. In Christian life, consistency is often built through ordinary decisions: truthfulness, patience, forgiveness and service. Do not measure spiritual growth only by how inspired you feel; look at the character your choices are producing. {$hash}"
        ];
        return ['Sunday reflection',$texts[(int)$date->format('W')%count($texts)],'Faith'];
    }
    if ($dow===6) {
        $texts=[
            "Saturday permission slip: slow down a little. Rest is not laziness when it is intentional; it is how you protect the energy and attention needed for meaningful work. Enjoy the people around you, tidy one small thing if you feel like it, and leave room to do absolutely nothing for a while. {$hash}",
            "Not every free hour needs to become a productivity project. Take a walk, enjoy a film, call someone you have missed or simply sleep properly. Rest becomes useful when it helps you return with a clearer mind—not when it becomes another source of guilt. Happy Saturday. {$hash}",
            "Today can be simple. Put the urgent noise aside, enjoy your weekend and give your mind a break from constant input. Creativity often needs empty space; not every good idea arrives while you are forcing yourself to work. {$hash}"
        ];
        return ['A Saturday pause',$texts[(int)$date->format('W')%count($texts)],'Life Observations'];
    }
    if ($dow===5) {
        $texts=[
            "Friday reminder: finish the week responsibly, then give yourself permission to enjoy the weekend. Before logging off, write down the one unfinished task that matters most and the next action it needs. That small habit reduces the mental load of carrying every loose end into your rest. Have a good weekend. {$hash}",
            "The weekend is close. Celebrate progress, even if the list is not complete. A practical way to close the week is to review three things: what worked, what wasted time and what deserves attention next week. Reflection turns experience into improvement. {$hash}",
            "Work hard, but do not make busyness your identity. Close the important loops, appreciate the people who helped you this week and make space for life outside your responsibilities. A healthy ambition should leave room for relationships, rest and gratitude. Happy Friday. {$hash}"
        ];
        return ['Weekend note',$texts[(int)$date->format('W')%count($texts)],'Life Observations'];
    }

    $weekdayPosts=[
        "A useful idea worth understanding: {$theme}. {$angle}. The practical lesson is to learn the principle before memorising the terminology. Once you understand why something works, you can recognise it in situations that look completely different. Keep asking what problem the idea solves—and where its limits are. {$hash}",
        "Here is a small learning challenge for today: explain {$theme} in your own words without looking it up. Then check your explanation against a reliable source. This is retrieval practice: trying to recall information strengthens learning and exposes gaps that rereading can hide. {$angle}. {$hash}",
        "One mistake people make with {$theme} is treating a simple explanation as the whole story. {$angle}. Good thinking means knowing both the useful rule and the conditions where it stops applying. Understanding the limits of an idea is part of understanding the idea itself. {$hash}",
        "Let's make {$theme} easier to understand. Start with the real-world problem, identify the principle behind it, then look at one example. {$angle}. You do not need complicated language to think deeply; you need clear definitions and evidence that supports the conclusion. {$hash}"
    ];
    $body=$weekdayPosts[((int)$date->format('z')+(int)$date->format('W'))%count($weekdayPosts)];
    return [$theme,$body,$category];
}

function desny_seed_annual_publications(): int {
 $themes=[
 ['Technology','How the internet moves information','Explain packets, routing, DNS, HTTP, encryption, caching, CDNs'],
 ['Programming','How computers execute instructions','Explain compilers, interpreters, memory, variables, data types, algorithms'],
 ['Artificial Intelligence','What AI systems actually learn','Explain tokens, training data, parameters, embeddings, hallucinations, inference'],
 ['Cyber and digital safety','How everyday digital security works','Explain password managers, MFA, phishing, HTTPS, backups, permissions'],
 ['Business','How businesses create and capture value','Explain unit economics, cash flow, margins, customer discovery, positioning, retention'],
 ['Entrepreneurship','How to test an idea before building','Explain problem interviews, prototypes, MVPs, validation, distribution, iteration'],
 ['Leadership','How teams coordinate under uncertainty','Explain delegation, incentives, feedback loops, decision rights, accountability'],
 ['Filmmaking','How visual storytelling communicates','Explain blocking, continuity, coverage, focal length, depth of field, sound bridges'],
 ['Storytelling','Why stories hold attention','Explain conflict, stakes, subtext, character goals, setup/payoff, point of view'],
 ['Education','How learning becomes durable','Explain retrieval practice, spaced repetition, interleaving, feedback, cognitive load'],
 ['Critical thinking','How to reason without fooling yourself','Explain falsifiability, base rates, correlation, steelmanning, cognitive bias, evidence quality'],
 ['Stoic philosophy','What classical Stoicism teaches','Explain dichotomy of control, virtue, impressions, assent, negative visualisation, cosmopolitanism'],
 ['Christian thought','How to read biblical texts carefully','Explain genre, context, parallel passages, translation, canon, historical setting'],
 ['History and society','How institutions shape societies','Explain incentives, institutions, urbanisation, trade, state capacity, social contracts'],
 ['Communication','How people misunderstand each other','Explain framing, active listening, ambiguity, nonverbal cues, persuasion, negotiation'],
 ['Personal finance','How money decisions compound','Explain inflation, compound interest, opportunity cost, diversification, liquidity, risk'],
 ['Science literacy','How scientific knowledge is built','Explain hypotheses, controls, peer review, replication, measurement, uncertainty'],
 ['Media literacy','How information spreads online','Explain algorithms, recommendation systems, source verification, deepfakes, context collapse, virality'],
 ['Product design','How useful interfaces reduce friction','Explain affordances, feedback, hierarchy, accessibility, progressive disclosure, usability testing'],
 ['Photography','How cameras turn light into images','Explain exposure triangle, shutter, aperture, ISO, white balance, dynamic range'],
 ['Audio production','How sound shapes an experience','Explain frequency, sampling, compression, noise floor, room treatment, microphone polar patterns'],
 ['Data literacy','How to interpret numbers responsibly','Explain distributions, median, averages, sampling bias, correlation, visualisation'],
 ['Law and citizenship','How democratic systems are accountable','Explain separation of powers, due process, local government, public records, civic participation'],
 ['Human behaviour','How habits and attention work','Explain cues, rewards, working memory, attention residue, motivation, environment design'],
 ['Innovation','How technologies spread through society','Explain diffusion, network effects, standards, switching costs, open source, platform ecosystems'],
 ['Web development','How a website request is served','Explain browser rendering, DOM, CSS cascade, APIs, sessions, databases'],
 ['Databases','How reliable data storage works','Explain keys, indexes, normalisation, transactions, constraints, backups'],
 ['Project management','How complex work stays on track','Explain scope, dependencies, milestones, risk registers, estimation, retrospectives'],
 ['Film business','How independent films reach audiences','Explain rights, budgets, festivals, distribution windows, marketing, revenue waterfalls'],
 ['Ethics','How to evaluate difficult choices','Explain consequences, duties, virtues, consent, conflicts of interest, moral luck'],
 ['World religions','How religious traditions developed','Explain textual traditions, ritual, interpretation, reform, oral history, comparative method'],
 ['Public speaking','How to make an argument clear','Explain thesis, evidence, signposting, pacing, audience analysis, rebuttal'],
 ['Work and careers','How professional skills become valuable','Explain portfolios, signalling, apprenticeships, transferable skills, negotiation, reputation'],
 ['Energy and environment','How modern energy systems work','Explain grids, baseload, storage, efficiency, renewables, lifecycle emissions'],
 ['Health literacy','How to assess health information','Explain absolute risk, clinical trials, placebo, screening, confounding, guidelines'],
 ['Geography','How place influences opportunity','Explain climate, resources, transport corridors, population density, borders, urban planning'],
 ['Economics','How markets coordinate choices','Explain supply, demand, elasticity, externalities, public goods, price signals'],
 ['Mathematics','Why mathematical thinking is useful','Explain probability, logarithms, functions, ratios, exponential growth, statistics'],
 ['Design history','How design movements shaped modern life','Explain Bauhaus, modernism, typography, industrial design, minimalism, user-centred design'],
 ['Leadership history','What historical decisions reveal about leadership','Explain logistics, coalition building, legitimacy, succession, institutions, strategic patience'],
 ['Language','How language shapes meaning','Explain etymology, semantics, pragmatics, metaphor, translation, language change'],
 ['Open technology','Why open standards matter','Explain interoperability, APIs, protocols, licensing, portability, community governance'],
 ['Privacy','What happens to personal data online','Explain metadata, cookies, trackers, data minimisation, encryption, consent'],
 ['Entrepreneurial finance','How early ventures manage scarce resources','Explain runway, burn rate, bootstrapping, working capital, pricing, customer acquisition cost'],
 ['Creative process','How creators develop original work','Explain constraints, research, drafts, iteration, collaboration, creative briefs'],
 ['Religion and history','How historical context changes interpretation','Explain ancient audiences, geography, calendars, political context, manuscript evidence, archaeology'],
 ['Learning technology','How digital tools support education','Explain CBT systems, learning analytics, adaptive learning, accessibility, assessment validity, feedback'],
 ['Mobile technology','How smartphones manage resources','Explain processors, RAM, storage, sensors, battery chemistry, mobile networks'],
 ['Networks','How connected systems communicate','Explain IP addresses, ports, TCP, latency, bandwidth, packet loss'],
 ['Security engineering','How secure systems are designed','Explain least privilege, threat modelling, patching, logging, secure defaults, incident response'],
 ['Social psychology','How groups influence decisions','Explain conformity, social proof, groupthink, norms, identity, bystander effect'],
 ['Global affairs','How countries cooperate and compete','Explain diplomacy, treaties, sanctions, trade blocs, soft power, international institutions'],
 ['Career development','How to build proof of competence','Explain deliberate practice, feedback, project evidence, mentorship, specialisation, lifelong learning']
 ];
    $lenses=['Define the core concept in plain language','Correct a common misconception with evidence','Show a practical example from everyday life','Explain the history or origin of the idea','Compare two related concepts people confuse','Give a simple experiment or exercise to understand it','Explain when the concept is useful and where its limits are'];
    $calendarInsert=db()->prepare("INSERT IGNORE INTO editorial_calendar(publish_date,category,theme,angle,occasion,status) VALUES(?,?,?,?,NULL,'planned')");
    $calendarDate=new DateTimeImmutable('2027-01-01',new DateTimeZone('Africa/Lagos'));
    $calendarEnd=new DateTimeImmutable('2028-01-01',new DateTimeZone('Africa/Lagos'));
    $occasions=[
      '2027-01-01'=>'New Year: the Gregorian calendar is a civil calendar; its year numbering and leap-year rules developed through centuries of calendar reform.',
      '2027-02-14'=>'Valentine’s Day: explore how a Christian feast day, medieval literature and modern commercial customs became connected over time.',
      '2027-03-08'=>'International Women’s Day: understand its roots in labour movements and campaigns for women’s rights.',
      '2027-03-22'=>'World Water Day: learn why safe water access involves infrastructure, public health and resource management.',
      '2027-03-28'=>'Easter Sunday: reflect on the central Christian claim of the resurrection and distinguish the biblical accounts from later cultural customs.',
      '2027-05-01'=>'Workers’ Day: learn how organised labour movements shaped working-hour standards and workplace protections.',
      '2027-06-05'=>'World Environment Day: consider how ecosystems, consumption and public policy interact.',
      '2027-10-05'=>'World Teachers’ Day: explore why feedback and retrieval practice matter in effective learning.',
      '2027-12-10'=>'Human Rights Day: revisit the idea that basic rights belong to people by virtue of being human.',
      '2027-12-25'=>'Christmas: consider the historical development of the celebration and distinguish biblical text from later traditions.'
    ];
    $dayIndex=0;
    for($d=$calendarDate;$d<$calendarEnd;$d=$d->modify('+1 day')) {
        $ymd=$d->format('Y-m-d');$week=intdiv($dayIndex,7);$theme=$themes[$week%count($themes)];
        $calendarInsert->execute([$ymd,$theme[0],$theme[1],$lenses[$dayIndex%7].' — '.$theme[2]]);
        if(isset($occasions[$ymd])) db()->prepare("UPDATE editorial_calendar SET occasion=? WHERE publish_date=?")->execute([$occasions[$ymd],$ymd]);
        $dayIndex++;
    }
    $start=new DateTimeImmutable('2027-01-01 00:00:00',new DateTimeZone('Africa/Lagos'));
    $end=new DateTimeImmutable('2028-01-01 00:00:00',new DateTimeZone('Africa/Lagos'));
    $find=db()->prepare('SELECT id FROM posts WHERE slug=? LIMIT 1');
    $insert=db()->prepare("INSERT INTO posts(title,body,category,hashtags,status,scheduled_at,slug,created_at) VALUES(?,?,?,?, 'scheduled',?,?,?)");
    $link=db()->prepare("UPDATE editorial_calendar SET status='scheduled',post_id=? WHERE publish_date=?");
    $made=0;
    for($date=$start;$date<$end;$date=$date->modify('+1 day')) {
        $ymd=$date->format('Y-m-d');
        $calendar=db()->prepare('SELECT * FROM editorial_calendar WHERE publish_date=? LIMIT 1');
        $calendar->execute([$ymd]);
        $day=$calendar->fetch();
        if(!$day) {
            $day=['theme'=>'A useful idea for today','category'=>'Life Observations','angle'=>'Share one clear, practical lesson.','occasion'=>null];
        }
        $slug='desny-daily-'.str_replace('-','',$ymd);
        $find->execute([$slug]);
        $existing=$find->fetchColumn();
        $scheduled=$ymd.' 00:00:00';
        if($existing) {
            $postId=(int)$existing;
            $link->execute([$postId,$ymd]);
        } else {
            [$title,$body,$category]=desny_annual_post_text($date,$day);
            $insert->execute([$title,$body,$category,'#zekpodestiny #desny101',$scheduled,$slug,$scheduled]);
            $postId=(int)db()->lastInsertId();
            $link->execute([$postId,$ymd]);
            $made++;
        }

        // Sundays retain their faith/reset publication and receive a second,
        // independent learning note from the day's editorial calendar.
        if((int)$date->format('w')===0) {
            $extraSlug='desny-sunday-topic-'.str_replace('-','',$ymd);
            $find->execute([$extraSlug]);
            if(!$find->fetchColumn()) {
                $extraBody="A second idea for today: {$day['theme']}. {$day['angle']}. Take one concept, test it against a real example and explain it in your own words. Clear understanding is more valuable than memorising impressive terminology. #zekpodestiny #desny101";
                $insert->execute([$day['theme'], $extraBody, $day['category'], '#zekpodestiny #desny101', $scheduled, $extraSlug, $scheduled]);
                $made++;
            }
        }
        // The first day of every month gets a separate monthly reset message.
        if((int)$date->format('j')===1) {
            $extraSlug='desny-new-month-'.str_replace('-','',$ymd);
            $find->execute([$extraSlug]);
            if(!$find->fetchColumn()) {
                $month=$date->format('F');
                $extraBody="Welcome to {$month}. A new month is not a magic reset, but it is a useful checkpoint. Choose one priority that deserves consistent attention, one habit that needs tightening and one distraction you will reduce. Keep the plan realistic, review your progress weekly and let your actions—not announcements—define the month. #zekpodestiny #desny101";
                $insert->execute(["Hello, {$month}", $extraBody, 'Life Observations', '#zekpodestiny #desny101', $scheduled, $extraSlug, $scheduled]);
                $made++;
            }
        }
    }
    return $made;
}
