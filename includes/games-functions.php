<?php
/**
 * TeachLuma Games — metadata for the interactive HTML5 classroom games
 * library. A plain config array, not a database table: each game is a
 * genuinely bespoke, hand-built HTML5 bundle (assets/games/<slug>/index.html
 * — the same convention already used by config.php's PRACTICE_ACTIVITIES),
 * not admin-generated content, so there is nothing here an admin form would
 * meaningfully CRUD. Adding a new game means adding one entry below plus
 * its own self-contained bundle — nothing else needs to change.
 *
 * Fields per game:
 *   slug              string   URL slug, also the assets/games/<slug>/ folder name
 *   title             string
 *   subject           string   display label, e.g. "Math"
 *   grade             string   display label, e.g. "Grade 1–2"
 *   topic             string
 *   difficulty        string   "Easy" | "Medium" | "Advanced"
 *   short_description string   one-sentence summary for cards
 *   what_students_practice array<string>  bullet list for the game landing page
 *   how_to_use        array<string>  short numbered classroom-use steps
 *   thumbnail         ?string  URL to a thumbnail image, or null to use the default icon tile
 *   featured          bool     whether this game is eligible for homepage/hub "Featured" placement
 *   team_play         bool     optional, default true — whether the game offers "2 Teams" play
 *
 * HTML games uploaded from Admin > Games (includes/uploaded-games-functions.php)
 * are merged in by get_all_games() in the same shape, with 'source' => 'upload'.
 */

require_once __DIR__ . '/uploaded-games-functions.php';

/** Every game on the hub: the built-in games, then published uploads (newest first). */
function get_all_games(): array
{
    return array_merge(get_builtin_games(), get_published_uploaded_games());
}

/** The hand-built games bundled with the site, in display order. */
function get_builtin_games(): array
{
    return [
        [
            'slug'                   => 'number-challenge',
            'title'                  => 'Number Challenge',
            'subject'                => 'Math',
            'grade'                  => 'Grade 1–2',
            'topic'                  => 'Addition & Subtraction',
            'difficulty'             => 'Easy',
            'short_description'      => 'Practice addition, subtraction and mental math in a fast-paced whole-class game.',
            'what_students_practice' => [
                'Addition within 20',
                'Subtraction within 20',
                'Quick mental math recall',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose a mode, question count and timer on the start screen.',
                'Show each question and let students discuss the answer.',
                'Select the answer together, then move to the next question.',
            ],
            'thumbnail' => asset_url('images/games/number-challenge-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'vocabulary-match',
            'title'                  => 'Vocabulary Match',
            'subject'                => 'ESL',
            'grade'                  => 'Kindergarten–Grade 2',
            'topic'                  => 'Vocabulary',
            'difficulty'             => 'Easy',
            'short_description'      => 'A picture-and-word memory matching game covering animals, food and colors vocabulary.',
            'what_students_practice' => [
                'Matching pictures to their English word',
                'Core vocabulary: animals, food and colors',
                'Visual memory and turn-taking',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose a category and number of pairs on the start screen.',
                'Call on students to pick two cards and say the word aloud.',
                'Keep going until every picture is matched with its word.',
            ],
            'thumbnail' => asset_url('images/games/vocabulary-match-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'phonics-sound-match',
            'title'                  => 'Phonics Sound Match',
            'subject'                => 'ESL',
            'grade'                  => 'Kindergarten–Grade 1',
            'topic'                  => 'Phonics',
            'difficulty'             => 'Easy',
            'short_description'      => 'Practice beginning, ending and middle sounds by matching a sound to a picture and word.',
            'what_students_practice' => [
                'Identifying beginning, middle and ending sounds',
                'Matching a sound to a picture and its word',
                'Phonemic awareness for early reading',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose a level: Easy, Medium or Hard.',
                'Say the target sound aloud and let students think of the answer.',
                'Click the picture-word that matches, then move to the next round.',
            ],
            'thumbnail' => asset_url('images/games/phonics-sound-match-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'daily-routines-adventure',
            'title'                  => 'Daily Routines Adventure',
            'subject'                => 'ESL',
            'grade'                  => 'Grade 1–3',
            'topic'                  => 'Daily Routines & Sentences',
            'difficulty'             => 'Easy',
            'short_description'      => 'Five mini-activities covering daily routines vocabulary — ordering, matching, sentence building, telling time and reading comprehension.',
            'what_students_practice' => [
                'Daily routine vocabulary and sequencing',
                'Building simple sentences from words',
                'Telling time and matching it to routines',
                'Reading short stories and answering questions',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Work through the five activities in any order using the tabs.',
                'Discuss each answer as a class before moving to the next question.',
                'Complete all five activities to finish the game.',
            ],
            'thumbnail' => asset_url('images/games/daily-routines-adventure-thumb.svg'),
            'featured'  => true,
            'team_play' => false,
        ],
        [
            'slug'                   => 'sentence-builder',
            'title'                  => 'Sentence Builder',
            'subject'                => 'ESL',
            'grade'                  => 'Grade 1–4',
            'topic'                  => 'Word Order & Questions',
            'difficulty'             => 'Easy',
            'short_description'      => 'Tap scrambled word tiles into the right order to build sentences and questions, from "I like apples." to the past and future.',
            'what_students_practice' => [
                'Word order in statements and questions',
                'Capital letters and end punctuation',
                'Question words, do/does and past and future sentences',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Sentences, Questions or Mixed and a difficulty level.',
                'Read the tiles aloud together, then tap them in order and press Check.',
                'Each finished sentence is read aloud, so students hear the correct model.',
            ],
            'thumbnail' => asset_url('images/games/sentence-builder-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'spell-it',
            'title'                  => 'Spell It!',
            'subject'                => 'ESL',
            'grade'                  => 'Kindergarten–Grade 2',
            'topic'                  => 'Phonics & Spelling',
            'difficulty'             => 'Easy',
            'short_description'      => 'Look at the picture, listen to the word, and choose the missing letter or sound — first sounds, vowels, and sh, ch, th.',
            'what_students_practice' => [
                'Beginning sounds and consonant blends (fr, tr, sn...)',
                'Short vowels and vowel teams (ee, oo, oa, ai)',
                'Digraphs: sh, ch, th, ck, wh and ng',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose First sound, Vowels or sh ch th, and a difficulty level.',
                'The word is spoken aloud; press Hear the word to repeat it.',
                'Say the sound together as a class before choosing the answer.',
            ],
            'thumbnail' => asset_url('images/games/spell-it-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'opposites-synonyms',
            'title'                  => 'Opposites & Synonyms',
            'subject'                => 'ESL',
            'grade'                  => 'Grade 2–5',
            'topic'                  => 'Vocabulary',
            'difficulty'             => 'Medium',
            'short_description'      => 'Find the opposite or the word with the same meaning — from hot and cold to generous and selfish.',
            'what_students_practice' => [
                'Opposites (antonyms) at three levels',
                'Synonyms, from big = large to purchase = buy',
                'Building academic vocabulary for reading and writing',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Opposites, Synonyms or Mixed and a difficulty level.',
                'Press Hear it so students hear each word pronounced.',
                'After each answer, ask students to use both words in a sentence.',
            ],
            'thumbnail' => asset_url('images/games/opposites-synonyms-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'verb-tense-challenge',
            'title'                  => 'Verb Tense Challenge',
            'subject'                => 'ESL',
            'grade'                  => 'Grade 3–6',
            'topic'                  => 'Verb Tenses',
            'difficulty'             => 'Medium',
            'short_description'      => 'Choose the correct verb form to complete each sentence — present, past and future, with a short grammar tip after every answer.',
            'what_students_practice' => [
                'Present simple vs. present continuous',
                'Regular and irregular past simple, and past continuous',
                'Will, going to and the present perfect',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Present, Past or All tenses and a difficulty level.',
                'Find the time clue in the sentence (every day, now, yesterday...) before answering.',
                'Read the grammar tip aloud after each answer and give another example.',
            ],
            'thumbnail' => asset_url('images/games/verb-tense-challenge-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'place-value-digit-value',
            'title'                  => 'Place Value & Digit Value',
            'subject'                => 'Math',
            'grade'                  => 'Grade 1',
            'topic'                  => 'Place Value',
            'difficulty'             => 'Easy',
            'short_description'      => 'Identify the tens and ones place and figure out what a digit is really worth in a two-digit number.',
            'what_students_practice' => [
                'Naming the tens and ones place in a two-digit number',
                'Finding the value of a digit (e.g. the 5 in 57 is worth 50)',
                'Telling apart a digit from the value it represents',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Place Value, Digit Value or Mixed mode on the start screen.',
                'Look at the highlighted digit tile together and discuss the answer.',
                'Select the answer as a class, then move to the next number.',
            ],
            'thumbnail' => asset_url('images/games/place-value-digit-value-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'skip-counting',
            'title'                  => 'Skip Counting Challenge',
            'subject'                => 'Math',
            'grade'                  => 'Grade 2',
            'topic'                  => 'Skip Counting',
            'difficulty'             => 'Easy',
            'short_description'      => 'Count by 2s, 5s and 10s to find the missing number in a sequence.',
            'what_students_practice' => [
                'Counting forward by 2s, 5s and 10s',
                'Spotting the pattern in a number sequence',
                'Finding a missing number, not just the next one',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose a counting step (2s, 5s or 10s) and a difficulty level.',
                'Look at the sequence together and figure out the missing number.',
                'Select the answer as a class, then move to the next sequence.',
            ],
            'thumbnail' => asset_url('images/games/skip-counting-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'telling-time',
            'title'                  => 'What Time Is It?',
            'subject'                => 'Math',
            'grade'                  => 'Grade 1–3',
            'topic'                  => 'Telling Time',
            'difficulty'             => 'Easy',
            'short_description'      => 'Read an analog clock and choose the time in digits or in words — o\'clock and half past up to any five minutes.',
            'what_students_practice' => [
                'Reading the hour and minute hands',
                'O\'clock, half past, quarter past and quarter to',
                'Writing times in digits (3:30) and in words (half past 3)',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Digits, Words or Mixed and a difficulty level.',
                'Point to the short hand first, then the long hand, before answering.',
                'Wrong answers show common mistakes, so discuss why they are wrong.',
            ],
            'thumbnail' => asset_url('images/games/telling-time-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'times-tables-challenge',
            'title'                  => 'Times Tables Challenge',
            'subject'                => 'Math',
            'grade'                  => 'Grade 3',
            'topic'                  => 'Multiplication & Division',
            'difficulty'             => 'Easy',
            'short_description'      => 'Build multiplication and division fact fluency with fast-paced times-table questions.',
            'what_students_practice' => [
                'Multiplication facts up to the 12 times table',
                'Division as the inverse of multiplication',
                'Quick recall of times-table facts',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Multiplication, Division or Mixed mode on the start screen.',
                'Show each question and let students discuss the answer.',
                'Select the answer together, then move to the next question.',
            ],
            'thumbnail' => asset_url('images/games/times-tables-challenge-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'fraction-frenzy',
            'title'                  => 'Fraction Frenzy',
            'subject'                => 'Math',
            'grade'                  => 'Grade 4',
            'topic'                  => 'Equivalent & Comparing Fractions',
            'difficulty'             => 'Easy',
            'short_description'      => 'Spot equivalent fractions and compare fraction sizes using colorful visual fraction bars.',
            'what_students_practice' => [
                'Recognizing equivalent fractions (e.g. 1/2 = 2/4)',
                'Comparing two fractions to find which is greater',
                'Reading a fraction bar model',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Equivalent, Compare or Mixed mode on the start screen.',
                'Look at the fraction bar(s) together and reason about the answer.',
                'Select the answer as a class, then move to the next fraction.',
            ],
            'thumbnail' => asset_url('images/games/fraction-frenzy-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'decimal-detective',
            'title'                  => 'Decimal Detective',
            'subject'                => 'Math',
            'grade'                  => 'Grade 5',
            'topic'                  => 'Decimals',
            'difficulty'             => 'Medium',
            'short_description'      => 'Compare, round and read decimals to the thousandths on a colorful place-value chart.',
            'what_students_practice' => [
                'Comparing decimals with different numbers of digits (0.5 vs 0.45)',
                'Rounding decimals to the nearest whole, tenth or hundredth',
                'Finding the value of a digit in a decimal',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Compare, Rounding or Mixed, and tenths, hundredths or thousandths.',
                'Use the place-value chart to talk through each answer together.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/decimal-detective-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'ratio-percent-rally',
            'title'                  => 'Ratio & Percent Rally',
            'subject'                => 'Math',
            'grade'                  => 'Grade 6',
            'topic'                  => 'Ratios & Percents',
            'difficulty'             => 'Medium',
            'short_description'      => 'Find percents of numbers, convert fractions to percents, and simplify and complete ratios.',
            'what_students_practice' => [
                'Finding a percent of a number (e.g. 25% of 80)',
                'Writing fractions as percents',
                'Simplifying ratios and finding equivalent ratios',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Percents, Ratios or Mixed, then a difficulty level.',
                'Ask students to explain their strategy before selecting an answer.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/ratio-percent-rally-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'compare-numbers',
            'title'                  => 'Greater or Less?',
            'subject'                => 'Math',
            'grade'                  => 'Grade 1–3',
            'topic'                  => 'Comparing & Ordering Numbers',
            'difficulty'             => 'Easy',
            'short_description'      => 'Choose >, < or =, find the greatest or smallest number, and put numbers in order up to 1,000.',
            'what_students_practice' => [
                'Using the >, < and = symbols correctly',
                'Comparing numbers by place value (tens first, then ones)',
                'Ordering numbers from smallest to greatest',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Symbols, Biggest, Order or Mixed, then a number range.',
                'Ask students which place they compared first before they answer.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/compare-numbers-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'missing-number',
            'title'                  => 'Missing Number Mystery',
            'subject'                => 'Math',
            'grade'                  => 'Grade 1–4',
            'topic'                  => 'Missing Numbers & Inverse Operations',
            'difficulty'             => 'Medium',
            'short_description'      => 'Find the hidden number in addition, subtraction, multiplication and division sentences.',
            'what_students_practice' => [
                'Finding a missing addend or subtrahend (e.g. ? + 5 = 12)',
                'Missing factors and dividends (e.g. ? × 4 = 28)',
                'Using the inverse operation to check an answer',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose + and −, × and ÷, or Mixed, then a difficulty level.',
                'Ask students to say the "think backwards" sentence aloud.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/missing-number-thumb.svg'),
            'featured'  => false,
        ],
        [
            'slug'                   => 'division-dash',
            'title'                  => 'Division Dash',
            'subject'                => 'Math',
            'grade'                  => 'Grade 3–4',
            'topic'                  => 'Division & Remainders',
            'difficulty'             => 'Medium',
            'short_description'      => 'Share pictures equally, recall division facts and find remainders in a fast whole-class game.',
            'what_students_practice' => [
                'Division as equal sharing and as grouping',
                'Division facts up to 12 × 12',
                'Division with remainders (e.g. 23 ÷ 4 = 5 r 3)',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Sharing, Facts, Remainders or Mixed, then a difficulty level.',
                'For sharing questions, let students group the pictures on the board.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/division-dash-thumb.svg'),
            'featured'  => false,
        ],
        [
            'slug'                   => 'shape-detective',
            'title'                  => 'Shape Detective',
            'subject'                => 'Math',
            'grade'                  => 'Grade 1–3',
            'topic'                  => '2D & 3D Shapes',
            'difficulty'             => 'Easy',
            'short_description'      => 'Name 2D shapes and 3D solids, and count sides, corners, faces and edges.',
            'what_students_practice' => [
                'Naming 2D shapes, including turned and unusual triangles',
                'Naming 3D shapes such as cubes, cylinders, cones and pyramids',
                'Counting sides and corners, and faces, edges and vertices',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose 2D shapes, 3D shapes, Count or Mixed, then a difficulty level.',
                'Ask students to point to the sides or faces as they count.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/shape-detective-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'area-perimeter',
            'title'                  => 'Area & Perimeter',
            'subject'                => 'Math',
            'grade'                  => 'Grade 3–5',
            'topic'                  => 'Area & Perimeter',
            'difficulty'             => 'Medium',
            'short_description'      => 'Find the area and perimeter of rectangles and L-shapes, from counting squares to using formulas.',
            'what_students_practice' => [
                'Finding area by counting squares and by multiplying',
                'Finding perimeter by adding all the sides',
                'Splitting L-shapes into rectangles',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Area, Perimeter or Mixed, then a difficulty level.',
                'Ask students whether the question is about the inside or the edge.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/area-perimeter-thumb.svg'),
            'featured'  => false,
        ],
        [
            'slug'                   => 'graph-reader',
            'title'                  => 'Graph Detective',
            'subject'                => 'Math',
            'grade'                  => 'Grade 2–4',
            'topic'                  => 'Bar Graphs & Pictographs',
            'difficulty'             => 'Easy',
            'short_description'      => 'Read bar graphs and pictographs to find totals, differences and the most and least popular.',
            'what_students_practice' => [
                'Reading bar graphs with scales of 1, 2 and 5',
                'Using a pictograph key (including half pictures)',
                'Answering "how many more" and "how many altogether" questions',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Bar graphs, Pictographs or Mixed, then a difficulty level.',
                'Read the title and the key together before answering.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/graph-reader-thumb.svg'),
            'featured'  => false,
        ],
        [
            'slug'                   => 'science-sorter',
            'title'                  => 'Science Sorter',
            'subject'                => 'Science',
            'grade'                  => 'Grade 1–3',
            'topic'                  => 'Classifying Living Things & Matter',
            'difficulty'             => 'Easy',
            'short_description'      => 'Sort things into living or non-living, animal groups, and solids, liquids and gases — with a fun fact for tricky ones.',
            'what_students_practice' => [
                'Telling living things from non-living things',
                'Classifying animals as mammals, birds, fish, reptiles or insects',
                'Sorting materials into solids, liquids and gases',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Living?, Animals or Matter; Hard adds tricky items like bats and sand.',
                'Read the fun fact aloud after each answer and discuss why.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/science-sorter-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'habitat-explorer',
            'title'                  => 'Habitat Explorer',
            'subject'                => 'Science',
            'grade'                  => 'Grade 2–4',
            'topic'                  => 'Habitats & Adaptations',
            'difficulty'             => 'Medium',
            'short_description'      => 'Match animals and plants to the ocean, desert, rainforest, polar lands, grassland or river — and discover how their bodies help them survive.',
            'what_students_practice' => [
                'Naming six habitats and the animals that live in them',
                'How adaptations (fur, humps, gills, big ears) help living things survive',
                'Reading and discussing short science facts',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Habitats, Adaptations or Mixed and a difficulty level.',
                'Read the fun fact aloud after each answer and discuss it.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/habitat-explorer-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'body-explorer',
            'title'                  => 'Human Body Explorer',
            'subject'                => 'Science',
            'grade'                  => 'Grade 1–4',
            'topic'                  => 'The Senses & Body Organs',
            'difficulty'             => 'Easy',
            'short_description'      => 'Match everyday moments to the five senses, and find out what the heart, lungs, brain and other organs do.',
            'what_students_practice' => [
                'The five senses and the body parts we use for each',
                'What the main organs do (heart, lungs, brain, stomach and more)',
                'How bones and muscles work together',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Senses, Body parts or Mixed, then a difficulty level.',
                'Ask students to point to the body part on themselves before answering.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/body-explorer-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'life-cycles',
            'title'                  => 'Life Cycle Line-Up',
            'subject'                => 'Science',
            'grade'                  => 'Grade 2–4',
            'topic'                  => 'Life Cycles',
            'difficulty'             => 'Easy',
            'short_description'      => 'Put the stages of a butterfly, frog, chicken, plant and other life cycles in order, then say what comes next.',
            'what_students_practice' => [
                'Ordering life cycle stages (egg, larva, pupa, adult)',
                'Comparing life cycles of insects, amphibians, birds, plants and people',
                'Words such as metamorphosis, larva, pupa and nymph',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Line them up, What comes next? or Mixed, then a level.',
                'Ask students to describe each stage before they tap it.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/life-cycles-thumb.svg'),
            'featured'  => false,
        ],
        [
            'slug'                   => 'food-chains',
            'title'                  => 'Food Chain Challenge',
            'subject'                => 'Science',
            'grade'                  => 'Grade 3–5',
            'topic'                  => 'Food Chains & Food Webs',
            'difficulty'             => 'Medium',
            'short_description'      => 'Build food chains from producer to top predator, and sort living things into producers, herbivores, carnivores, omnivores and decomposers.',
            'what_students_practice' => [
                'Building food chains that start with a producer',
                'Producers, herbivores, carnivores, omnivores and decomposers',
                'Predicting what happens when one link in a chain disappears',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Build a chain, Who eats what? or Mixed, then a level.',
                'Remind students that the arrow means is eaten by.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/food-chains-thumb.svg'),
            'featured'  => false,
        ],
        [
            'slug'                   => 'forces-lab',
            'title'                  => 'Forces Lab',
            'subject'                => 'Science',
            'grade'                  => 'Grade 1–4',
            'topic'                  => 'Forces, Magnets, Floating & Sinking',
            'difficulty'             => 'Easy',
            'short_description'      => 'Decide push or pull, name the force, test what a magnet attracts and predict what floats or sinks.',
            'what_students_practice' => [
                'Pushes and pulls in everyday life',
                'Gravity, friction, magnetism and air and water resistance',
                'Magnetic materials, magnet poles, and floating and sinking',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Forces, Magnets, Float or sink, or Mixed, then a level.',
                'Ask students to predict first, then try real objects if you have them.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/forces-lab-thumb.svg'),
            'featured'  => true,
        ],
        [
            'slug'                   => 'space-explorer',
            'title'                  => 'Space Explorer',
            'subject'                => 'Science',
            'grade'                  => 'Grade 3–6',
            'topic'                  => 'The Solar System, Earth, Sun & Moon',
            'difficulty'             => 'Medium',
            'short_description'      => 'Learn the planets and their order, and explain day and night, years, seasons and the phases of the Moon.',
            'what_students_practice' => [
                'The eight planets, their order and key facts',
                'Why we have day and night, years and seasons',
                'Naming the phases of the Moon',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Planets, Earth, Sun and Moon, or Mixed, then a level.',
                'Use a lamp and a ball to act out day and night after the game.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/space-explorer-thumb.svg'),
            'featured'  => false,
        ],
        [
            'slug'                   => 'circuit-check',
            'title'                  => 'Circuit Check',
            'subject'                => 'Science',
            'grade'                  => 'Grade 4–6',
            'topic'                  => 'Electric Circuits, Conductors & Insulators',
            'difficulty'             => 'Medium',
            'short_description'      => 'Look at a circuit and decide if the bulb will light, and sort materials into conductors and insulators.',
            'what_students_practice' => [
                'Complete and incomplete circuits, switches and breaks',
                'Conductors and insulators',
                'Why bulbs get brighter or dimmer, and staying safe with electricity',
            ],
            'how_to_use' => [
                'Open the game on your laptop or tablet.',
                'Connect to a projector or classroom display, if you have one.',
                'Choose Circuits, Materials or Mixed, then a level.',
                'Ask students to trace the loop with a finger to find any gap.',
                'Play solo, or pick 2 Teams for a class competition.',
            ],
            'thumbnail' => asset_url('images/games/circuit-check-thumb.svg'),
            'featured'  => false,
        ],
        // Future games (see get_related_games() and the Number Challenge
        // architecture for how a new mode/game slots in without rebuilding
        // the hub): Number Recognition, Missing Number, Number Bonds, etc.
        // The Grade 1-6 Math arc is complete (place value, skip counting,
        // times tables, fractions, decimals, ratios & percents).
    ];
}

/** Up to $limit featured games, for the homepage and hub "Featured" rail. */
function get_featured_games(int $limit = 3): array
{
    $featured = array_values(array_filter(get_all_games(), static fn(array $g): bool => !empty($g['featured'])));

    return array_slice($featured, 0, max(1, $limit));
}

function get_game_by_slug(string $slug): ?array
{
    foreach (get_all_games() as $game) {
        if ($game['slug'] === $slug) {
            return $game;
        }
    }

    return null;
}

/** Other games for a "More Games" section — same subject first, then anything else, excluding the current game. */
function get_related_games(array $game, int $limit = 3): array
{
    $others = array_values(array_filter(get_all_games(), static fn(array $g): bool => $g['slug'] !== $game['slug']));

    usort($others, static function (array $a, array $b) use ($game): int {
        $aMatch = $a['subject'] === $game['subject'] ? 0 : 1;
        $bMatch = $b['subject'] === $game['subject'] ? 0 : 1;

        return $aMatch <=> $bMatch;
    });

    return array_slice($others, 0, max(1, $limit));
}

/** Maps a game's display subject label to the CSS accent key used by the site-wide --subject-* variables (game-card.php, game.php, style.css). */
function game_subject_key(string $subject): string
{
    return subject_key($subject);
}

/**
 * The embeddable game's URL. Built-in games live at
 * assets/games/<slug>/index.html; uploaded games are served sandboxed by
 * play-game.php (see includes/uploaded-games-functions.php).
 */
function game_embed_url(array $game): string
{
    if (($game['source'] ?? '') === 'upload') {
        return base_url('play-game.php?slug=' . rawurlencode($game['slug']));
    }

    return asset_url('games/' . rawurlencode($game['slug']) . '/index.html');
}

/**
 * The image used when a game page is shared (Facebook, LINE, X) and in its
 * structured data. Social sites can't show SVG, so built-in games use the
 * PNG rendering of their thumbnail (assets/images/games/<slug>-og.png).
 */
function game_share_image(array $game): string
{
    if (is_uploaded_game($game)) {
        return !empty($game['thumbnail']) ? $game['thumbnail'] : asset_url('images/og-image.jpg');
    }

    $png = 'images/games/' . $game['slug'] . '-og.png';

    return is_file(ROOT_PATH . '/assets/' . $png) ? asset_url($png) : asset_url('images/og-image.jpg');
}

/** Whether a game is an admin-uploaded HTML game (sandboxed, no built-in teams/tracking). */
function is_uploaded_game(array $game): bool
{
    return ($game['source'] ?? '') === 'upload';
}

// -----------------------------------------------------------------------
// PLAY TRACKING — real usage counts for the admin dashboard, recorded by
// api/game-track.php whenever a game's own JS fires a "started"/"completed"
// event. game_slug is validated against get_all_games() before anything is
// written, so a bad or made-up slug can never pollute the table.
// -----------------------------------------------------------------------

/** Records one real play event. Silently a no-op for an unknown slug/event — the caller (api/game-track.php) already validates, this is just a second line of defense. */
function record_game_play(string $slug, string $eventType): void
{
    if (!in_array($eventType, ['started', 'completed'], true) || !get_game_by_slug($slug)) {
        return;
    }

    $userId = is_logged_in() ? (int)$_SESSION['user_id'] : null;

    getDB()->prepare('INSERT INTO game_plays (game_slug, event_type, user_id) VALUES (?, ?, ?)')
        ->execute([$slug, $eventType, $userId]);
}

/** Total "started" plays across every game, all time — the admin dashboard's headline number. */
function get_total_game_plays(): int
{
    return (int)getDB()->query("SELECT COUNT(*) FROM game_plays WHERE event_type = 'started'")->fetchColumn();
}

/** "started" plays so far this calendar month. */
function get_game_plays_this_month(): int
{
    $stmt = getDB()->prepare(
        "SELECT COUNT(*) FROM game_plays WHERE event_type = 'started' AND DATE_FORMAT(played_at, '%Y-%m') = ?"
    );
    $stmt->execute([date('Y-m')]);

    return (int)$stmt->fetchColumn();
}

/**
 * Per-game play stats for the admin dashboard breakdown table — every
 * configured game is listed even with zero real plays (never omitted,
 * never fabricated), ordered by most-played first.
 */
function get_game_play_stats(): array
{
    $stmt = getDB()->prepare(
        "SELECT
            SUM(CASE WHEN event_type = 'started' THEN 1 ELSE 0 END) AS started,
            SUM(CASE WHEN event_type = 'completed' THEN 1 ELSE 0 END) AS completed
         FROM game_plays
         WHERE game_slug = ?"
    );

    $rows = [];
    foreach (get_all_games() as $game) {
        $stmt->execute([$game['slug']]);
        $counts = $stmt->fetch();

        $rows[] = [
            'slug'      => $game['slug'],
            'title'     => $game['title'],
            'subject'   => $game['subject'],
            'started'   => (int)($counts['started'] ?? 0),
            'completed' => (int)($counts['completed'] ?? 0),
        ];
    }

    usort($rows, static fn(array $a, array $b): int => $b['started'] <=> $a['started']);

    return $rows;
}
