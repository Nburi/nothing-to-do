<?php

// Refactor step 1.2: messages of the week plan editor.
return [
    // 4.5 round 1: the add form showed raw field names ("category id", "end"). Names and messages for it.
    'fields' => ['start' => 'Beginn', 'end' => 'Ende', 'title' => 'Name', 'categoryId' => 'Kategorie', 'date' => 'Datum', 'from' => 'Ab-Datum', 'weekdays' => 'Wochentage'],
    'weekdays_required' => 'Wähle mindestens einen Wochentag.',
    'category_name_required' => 'Gib der Kategorie einen Namen.',
    'area_name_required' => 'Gib dem Bereich einen Namen.',
    'area_name_long' => 'Der Bereichsname ist zu lang (höchstens 60 Zeichen).',
    'area_name_taken' => 'Diesen Bereich gibt es schon.',
    'end_after_start' => 'Das Ende muss nach dem Beginn liegen.',
    'title_or_category' => 'Gib dem Block einen Namen oder wähle eine Kategorie.',
    'too_short' => 'Ein Block dauert mindestens :minutes Minuten.',
    'not_on_that_day' => 'An diesem Tag findet der Block nicht statt.',
    'pause_too_long' => 'Eine Pause darf höchstens ein Jahr lang sein.',
];
