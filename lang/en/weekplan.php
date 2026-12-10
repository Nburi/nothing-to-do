<?php

// Refactor step 1.2: messages of the week plan editor.
return [
    'fields' => ['start' => 'start', 'end' => 'end', 'title' => 'name', 'categoryId' => 'category', 'date' => 'date', 'from' => 'from date', 'weekdays' => 'weekdays'],
    'weekdays_required' => 'Pick at least one weekday.',
    'category_name_required' => 'Give the category a name.',
    'area_name_required' => 'Give the area a name.',
    'area_name_long' => 'The area name is too long (60 characters at most).',
    'area_name_taken' => 'This area already exists.',
    'end_after_start' => 'The end must be after the start.',
    'title_or_category' => 'Give the block a name or pick a category.',
    'too_short' => 'A block lasts at least :minutes minutes.',
    'not_on_that_day' => 'This block does not take place on that day.',
    'pause_too_long' => 'A pause can be one year long at most.',
];
