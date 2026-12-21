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
        if($existing) {
            $link->execute([(int)$existing,$ymd]);
            continue;
        }
        [$title,$body,$category]=desny_annual_post_text($date,$day);
        $scheduled=$ymd.' 00:00:00';
        $insert->execute([$title,$body,$category,'#zekpodestiny #desny101',$scheduled,$slug,$scheduled]);
        $postId=(int)db()->lastInsertId();
        $link->execute([$postId,$ymd]);
        $made++;
    }
    return $made;
}
