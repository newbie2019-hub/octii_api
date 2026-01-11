<?php

namespace Database\Seeders;

use App\Models\Card;
use App\Models\CardState;
use App\Models\Deck;
use App\Models\ReviewLog;
use App\Models\StudySession;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeckAndCardSeeder extends Seeder
{
    /**
     * Real flashcard content organized by topic
     */
    private array $flashcardData = [
        'Spanish Vocabulary' => [
            'description' => 'Essential Spanish words and phrases for beginners',
            'cards' => [
                ['front' => 'Hello', 'back' => 'Hola'],
                ['front' => 'Goodbye', 'back' => 'Adiós'],
                ['front' => 'Please', 'back' => 'Por favor'],
                ['front' => 'Thank you', 'back' => 'Gracias'],
                ['front' => 'Yes', 'back' => 'Sí'],
                ['front' => 'No', 'back' => 'No'],
                ['front' => 'Excuse me', 'back' => 'Perdón / Disculpe'],
                ['front' => "I don't understand", 'back' => 'No entiendo'],
                ['front' => 'Where is the bathroom?', 'back' => '¿Dónde está el baño?'],
                ['front' => 'How much does it cost?', 'back' => '¿Cuánto cuesta?'],
                ['front' => 'Water', 'back' => 'Agua'],
                ['front' => 'Food', 'back' => 'Comida'],
                ['front' => 'House', 'back' => 'Casa'],
                ['front' => 'Friend', 'back' => 'Amigo/Amiga'],
                ['front' => 'Family', 'back' => 'Familia'],
            ],
            'tags' => ['Spanish', 'Vocabulary', 'Beginner', 'Language Learning'],
        ],
        'JavaScript Fundamentals' => [
            'description' => 'Core JavaScript concepts and syntax',
            'cards' => [
                ['front' => 'What does "let" do in JavaScript?', 'back' => 'Declares a block-scoped variable that can be reassigned'],
                ['front' => 'What does "const" do?', 'back' => 'Declares a block-scoped variable that cannot be reassigned'],
                ['front' => 'What is a closure?', 'back' => 'A function that has access to variables in its outer (enclosing) lexical scope, even after the outer function has returned'],
                ['front' => 'What is the difference between == and ===?', 'back' => '== performs type coercion before comparison, === compares both value and type without coercion'],
                ['front' => 'What is hoisting?', 'back' => 'JavaScript\'s behavior of moving declarations to the top of the current scope before code execution'],
                ['front' => 'What is the "this" keyword?', 'back' => 'A reference to the object that is executing the current function'],
                ['front' => 'What is a Promise?', 'back' => 'An object representing the eventual completion or failure of an asynchronous operation'],
                ['front' => 'What does Array.map() do?', 'back' => 'Creates a new array by calling a function on every element in the calling array'],
                ['front' => 'What is destructuring?', 'back' => 'A syntax that allows unpacking values from arrays or properties from objects into distinct variables'],
                ['front' => 'What is the spread operator (...)?', 'back' => 'Expands an iterable (like an array) into individual elements'],
            ],
            'tags' => ['JavaScript', 'Programming', 'Web Development', 'Frontend'],
        ],
        'World Capitals' => [
            'description' => 'Capital cities of countries around the world',
            'cards' => [
                ['front' => 'What is the capital of France?', 'back' => 'Paris'],
                ['front' => 'What is the capital of Japan?', 'back' => 'Tokyo'],
                ['front' => 'What is the capital of Brazil?', 'back' => 'Brasília'],
                ['front' => 'What is the capital of Australia?', 'back' => 'Canberra'],
                ['front' => 'What is the capital of Egypt?', 'back' => 'Cairo'],
                ['front' => 'What is the capital of India?', 'back' => 'New Delhi'],
                ['front' => 'What is the capital of Canada?', 'back' => 'Ottawa'],
                ['front' => 'What is the capital of South Africa?', 'back' => 'Pretoria (executive), Cape Town (legislative), Bloemfontein (judicial)'],
                ['front' => 'What is the capital of Russia?', 'back' => 'Moscow'],
                ['front' => 'What is the capital of Argentina?', 'back' => 'Buenos Aires'],
                ['front' => 'What is the capital of Turkey?', 'back' => 'Ankara'],
                ['front' => 'What is the capital of Thailand?', 'back' => 'Bangkok'],
            ],
            'tags' => ['Geography', 'Capitals', 'World', 'General Knowledge'],
        ],
        'Medical Terminology' => [
            'description' => 'Common medical terms and definitions',
            'cards' => [
                ['front' => 'What does "hypertension" mean?', 'back' => 'High blood pressure'],
                ['front' => 'What is "tachycardia"?', 'back' => 'Abnormally rapid heart rate'],
                ['front' => 'What does "bradycardia" mean?', 'back' => 'Abnormally slow heart rate'],
                ['front' => 'What is "dyspnea"?', 'back' => 'Difficulty breathing or shortness of breath'],
                ['front' => 'What does "edema" mean?', 'back' => 'Swelling caused by excess fluid trapped in body tissues'],
                ['front' => 'What is "hemoglobin"?', 'back' => 'Protein in red blood cells that carries oxygen'],
                ['front' => 'What does "inflammation" mean?', 'back' => 'Body\'s protective response to injury or infection, characterized by redness, heat, swelling, and pain'],
                ['front' => 'What is "pathogen"?', 'back' => 'A microorganism that causes disease'],
                ['front' => 'What does "benign" mean?', 'back' => 'Not cancerous; not harmful to health'],
                ['front' => 'What is "acute" vs "chronic"?', 'back' => 'Acute: sudden onset, short duration. Chronic: gradual onset, long duration'],
            ],
            'tags' => ['Medical', 'Healthcare', 'Terminology', 'Science'],
        ],
        'React Hooks' => [
            'description' => 'Understanding React Hooks and their use cases',
            'cards' => [
                ['front' => 'What does useState do?', 'back' => 'Allows you to add state to functional components. Returns an array with current state and a function to update it'],
                ['front' => 'What does useEffect do?', 'back' => 'Performs side effects in functional components. Runs after render and can optionally clean up'],
                ['front' => 'When does useEffect run?', 'back' => 'After every render by default, or when dependencies change if dependency array is provided'],
                ['front' => 'What is useContext used for?', 'back' => 'Accesses context values without prop drilling, consuming values from React Context'],
                ['front' => 'What does useRef do?', 'back' => 'Creates a mutable reference that persists across renders without causing re-renders when changed'],
                ['front' => 'What is useMemo?', 'back' => 'Memoizes expensive calculations, recomputing only when dependencies change'],
                ['front' => 'What is useCallback?', 'back' => 'Memoizes callback functions to prevent unnecessary re-renders in child components'],
                ['front' => 'What is useReducer?', 'back' => 'Alternative to useState for complex state logic, similar to Redux reducers'],
                ['front' => 'What are custom hooks?', 'back' => 'Reusable functions that use React hooks to encapsulate component logic'],
                ['front' => 'What is the rules of hooks?', 'back' => 'Only call hooks at the top level, only call hooks from React functions, don\'t call hooks conditionally'],
            ],
            'tags' => ['React', 'Hooks', 'JavaScript', 'Frontend', 'Web Development'],
        ],
        'Python Data Structures' => [
            'description' => 'Python built-in data structures and their methods',
            'cards' => [
                ['front' => 'What is a list in Python?', 'back' => 'An ordered, mutable collection of items, defined with square brackets []'],
                ['front' => 'What is a tuple?', 'back' => 'An ordered, immutable collection of items, defined with parentheses ()'],
                ['front' => 'What is a dictionary?', 'back' => 'An unordered collection of key-value pairs, defined with curly braces {}'],
                ['front' => 'What is a set?', 'back' => 'An unordered collection of unique items, defined with curly braces {} or set()'],
                ['front' => 'How to add an item to a list?', 'back' => 'Use .append(item) to add to end, or .insert(index, item) to add at position'],
                ['front' => 'How to remove an item from a list?', 'back' => 'Use .remove(item) to remove by value, .pop() to remove last item, or del list[index]'],
                ['front' => 'What is list comprehension?', 'back' => 'Concise way to create lists: [expression for item in iterable if condition]'],
                ['front' => 'How to merge two dictionaries?', 'back' => 'Use dict1.update(dict2) or dict1 | dict2 (Python 3.9+)'],
                ['front' => 'What does .keys() return?', 'back' => 'Returns a view object of all keys in the dictionary'],
                ['front' => 'What is the difference between .copy() and assignment?', 'back' => '.copy() creates a shallow copy, assignment creates a reference to the same object'],
            ],
            'tags' => ['Python', 'Data Structures', 'Programming', 'Backend'],
        ],
        'SQL Basics' => [
            'description' => 'Fundamental SQL commands and concepts',
            'cards' => [
                ['front' => 'What does SELECT do?', 'back' => 'Retrieves data from one or more tables'],
                ['front' => 'What is the difference between WHERE and HAVING?', 'back' => 'WHERE filters rows before grouping, HAVING filters groups after aggregation'],
                ['front' => 'What does INNER JOIN do?', 'back' => 'Returns only rows where there is a match in both tables'],
                ['front' => 'What does LEFT JOIN do?', 'back' => 'Returns all rows from left table and matching rows from right table, NULL if no match'],
                ['front' => 'What is a PRIMARY KEY?', 'back' => 'A unique identifier for each record in a table, cannot be NULL'],
                ['front' => 'What is a FOREIGN KEY?', 'back' => 'A field that links to the PRIMARY KEY of another table, establishing relationships'],
                ['front' => 'What does GROUP BY do?', 'back' => 'Groups rows with same values into summary rows, often used with aggregate functions'],
                ['front' => 'What are aggregate functions?', 'back' => 'Functions that perform calculations on multiple rows: COUNT, SUM, AVG, MAX, MIN'],
                ['front' => 'What does DISTINCT do?', 'back' => 'Returns only unique values, removing duplicates'],
                ['front' => 'What is the difference between DELETE and TRUNCATE?', 'back' => 'DELETE removes specific rows and can be rolled back, TRUNCATE removes all rows and cannot be rolled back'],
            ],
            'tags' => ['SQL', 'Database', 'Backend', 'Data'],
        ],
        'Biology 101' => [
            'description' => 'Fundamental concepts in biology',
            'cards' => [
                ['front' => 'What is the basic unit of life?', 'back' => 'The cell'],
                ['front' => 'What is photosynthesis?', 'back' => 'The process by which plants convert light energy into chemical energy (glucose) using CO2 and water'],
                ['front' => 'What is DNA?', 'back' => 'Deoxyribonucleic acid - the molecule that carries genetic information'],
                ['front' => 'What are the four bases in DNA?', 'back' => 'Adenine (A), Thymine (T), Guanine (G), and Cytosine (C)'],
                ['front' => 'What is mitosis?', 'back' => 'Cell division that produces two identical daughter cells with the same number of chromosomes'],
                ['front' => 'What is meiosis?', 'back' => 'Cell division that produces four sex cells (gametes) with half the number of chromosomes'],
                ['front' => 'What is ATP?', 'back' => 'Adenosine triphosphate - the primary energy currency of cells'],
                ['front' => 'What is an enzyme?', 'back' => 'A protein that catalyzes (speeds up) biochemical reactions'],
                ['front' => 'What is homeostasis?', 'back' => 'The maintenance of stable internal conditions in an organism'],
                ['front' => 'What is natural selection?', 'back' => 'The process by which organisms better adapted to their environment tend to survive and reproduce'],
            ],
            'tags' => ['Biology', 'Science', 'Education', 'Life Science'],
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first user (or create one if none exists)
        $user = User::first();

        if (!$user) {
            $this->command->error('No user found. Please run UserSeeder first.');
            return;
        }

        DB::transaction(function () use ($user) {
            $this->command->info('Starting deck and card seeding...');

            // Create decks with cards
            foreach ($this->flashcardData as $deckName => $deckInfo) {
                $this->createDeckWithCards($user, $deckName, $deckInfo);
            }

            // Create a parent deck with child decks
            $this->createParentDeckStructure($user);

            $this->command->info('✓ Deck and card seeding completed!');
        });
    }

    /**
     * Create a deck with cards, tags, and fake progress
     */
    private function createDeckWithCards(User $user, string $deckName, array $deckInfo): void
    {
        $this->command->info("Creating deck: {$deckName}");

        // Create the deck
        $deck = Deck::create([
            'user_id' => $user->id,
            'name' => $deckName,
            'description' => $deckInfo['description'],
        ]);

        // Create tags for the deck
        $tags = [];
        foreach ($deckInfo['tags'] as $tagName) {
            $tag = Tag::firstOrCreate(
                ['user_id' => $user->id, 'name' => $tagName],
                ['color' => $this->generateRandomColor()]
            );
            $tags[] = $tag->id;
        }

        // Attach tags to deck
        $deck->tags()->attach($tags);

        // Create cards with varying progress levels
        $totalCards = count($deckInfo['cards']);
        $newCards = 0;
        $learningCards = 0;
        $reviewCards = 0;
        $matureCards = 0;

        foreach ($deckInfo['cards'] as $index => $cardData) {
            $card = Card::create([
                'deck_id' => $deck->id,
                'user_id' => $user->id,
                'front' => $cardData['front'],
                'back' => $cardData['back'],
                'card_type' => 'basic',
            ]);

            // Randomly assign some tags to cards
            $cardTags = fake()->randomElements($tags, rand(1, min(3, count($tags))));
            $card->tags()->attach($cardTags);

            // Create card state with realistic progress
            $progressType = $this->determineProgressType($index, $totalCards);

            switch ($progressType) {
                case 'new':
                    $this->createNewCardState($card, $user);
                    $newCards++;
                    break;
                case 'learning':
                    $this->createLearningCardState($card, $user);
                    $learningCards++;
                    break;
                case 'review':
                    $this->createReviewCardState($card, $user);
                    $reviewCards++;
                    break;
                case 'mature':
                    $this->createMatureCardState($card, $user);
                    $matureCards++;
                    break;
            }
        }

        // Create study sessions for this deck
        $this->createStudySessions($user, $deck, [
            'new' => $newCards,
            'learning' => $learningCards,
            'review' => $reviewCards,
            'mature' => $matureCards,
        ]);

        $this->command->info("  ✓ Created {$totalCards} cards (New: {$newCards}, Learning: {$learningCards}, Review: {$reviewCards}, Mature: {$matureCards})");
    }

    /**
     * Determine progress type for card based on distribution
     */
    private function determineProgressType(int $index, int $total): string
    {
        $ratio = $index / $total;

        // Realistic distribution: 20% new, 15% learning, 35% review, 30% mature
        if ($ratio < 0.20) return 'new';
        if ($ratio < 0.35) return 'learning';
        if ($ratio < 0.70) return 'review';
        return 'mature';
    }

    /**
     * Create a new card state (not yet studied)
     */
    private function createNewCardState(Card $card, User $user): void
    {
        CardState::create([
            'card_id' => $card->id,
            'user_id' => $user->id,
            'stability' => 0,
            'difficulty' => 5.0,
            'elapsed_days' => 0,
            'scheduled_days' => 0,
            'reps' => 0,
            'lapses' => 0,
            'state' => 0, // New
            'last_review' => null,
            'due' => now(),
            'retrievability' => null,
        ]);
    }

    /**
     * Create a learning card state (recently started)
     */
    private function createLearningCardState(Card $card, User $user): void
    {
        $reps = rand(1, 3);
        $lastReview = now()->subDays(rand(0, 2));

        $cardState = CardState::create([
            'card_id' => $card->id,
            'user_id' => $user->id,
            'stability' => fake()->randomFloat(2, 0.5, 2.0),
            'difficulty' => fake()->randomFloat(2, 4.0, 7.0),
            'elapsed_days' => rand(1, 3),
            'scheduled_days' => rand(1, 3),
            'reps' => $reps,
            'lapses' => rand(0, 1),
            'state' => 1, // Learning
            'last_review' => $lastReview,
            'due' => now()->subHours(rand(0, 12)), // Some due now
            'retrievability' => fake()->randomFloat(2, 0.7, 0.9),
        ]);

        // Create review logs
        $this->createReviewLogs($card, $cardState, $user, $reps, 'learning');
    }

    /**
     * Create a review card state (actively reviewing)
     */
    private function createReviewCardState(Card $card, User $user): void
    {
        $reps = rand(4, 15);
        $lastReview = now()->subDays(rand(1, 7));
        $dueDate = rand(0, 1) ? now()->addDays(rand(1, 5)) : now()->subDays(rand(0, 2));

        $cardState = CardState::create([
            'card_id' => $card->id,
            'user_id' => $user->id,
            'stability' => fake()->randomFloat(2, 2.0, 10.0),
            'difficulty' => fake()->randomFloat(2, 3.0, 8.0),
            'elapsed_days' => rand(3, 15),
            'scheduled_days' => rand(3, 10),
            'reps' => $reps,
            'lapses' => rand(0, 3),
            'state' => 2, // Review
            'last_review' => $lastReview,
            'due' => $dueDate,
            'retrievability' => fake()->randomFloat(2, 0.75, 0.95),
        ]);

        // Create review logs
        $this->createReviewLogs($card, $cardState, $user, $reps, 'review');
    }

    /**
     * Create a mature card state (well-learned)
     */
    private function createMatureCardState(Card $card, User $user): void
    {
        $reps = rand(15, 50);
        $lastReview = now()->subDays(rand(5, 30));
        $dueDate = now()->addDays(rand(10, 60));

        $cardState = CardState::create([
            'card_id' => $card->id,
            'user_id' => $user->id,
            'stability' => fake()->randomFloat(2, 10.0, 100.0),
            'difficulty' => fake()->randomFloat(2, 2.0, 6.0),
            'elapsed_days' => rand(15, 90),
            'scheduled_days' => rand(10, 60),
            'reps' => $reps,
            'lapses' => rand(0, 5),
            'state' => 2, // Review
            'last_review' => $lastReview,
            'due' => $dueDate,
            'retrievability' => fake()->randomFloat(2, 0.85, 0.98),
        ]);

        // Create review logs
        $this->createReviewLogs($card, $cardState, $user, $reps, 'mature');
    }

    /**
     * Create realistic review logs
     */
    private function createReviewLogs(Card $card, CardState $cardState, User $user, int $count, string $type): void
    {
        $startDate = match($type) {
            'learning' => now()->subDays(rand(1, 5)),
            'review' => now()->subDays(rand(5, 20)),
            'mature' => now()->subDays(rand(20, 90)),
            default => now()->subDays(rand(1, 10)),
        };

        for ($i = 0; $i < min($count, 20); $i++) { // Limit to last 20 reviews
            $reviewDate = $startDate->copy()->addDays($i * ($type === 'mature' ? rand(2, 5) : rand(0, 2)));

            // Realistic rating distribution
            $rating = $this->generateRealisticRating($type);

            $stabilityBefore = fake()->randomFloat(2, 0.1, ($i + 1) * 2);
            $stabilityAfter = $rating >= 3 ? $stabilityBefore * fake()->randomFloat(2, 1.2, 2.5) : $stabilityBefore * 0.7;

            $difficultyBefore = fake()->randomFloat(2, 3.0, 8.0);
            $difficultyAfter = $rating < 3 ? min(10, $difficultyBefore + 0.5) : max(1, $difficultyBefore - 0.2);

            ReviewLog::create([
                'user_id' => $user->id,
                'card_id' => $card->id,
                'card_state_id' => $cardState->id,
                'rating' => $rating,
                'review_duration_ms' => rand(1000, 30000), // 1-30 seconds
                'state_before' => $i === 0 ? 0 : ($i < 3 ? 1 : 2),
                'state_after' => $i < 2 ? 1 : 2,
                'stability_before' => $stabilityBefore,
                'stability_after' => $stabilityAfter,
                'difficulty_before' => $difficultyBefore,
                'difficulty_after' => $difficultyAfter,
                'reviewed_at' => $reviewDate,
            ]);
        }
    }

    /**
     * Generate realistic rating based on card maturity
     */
    private function generateRealisticRating(string $type): int
    {
        $rand = rand(1, 100);

        return match($type) {
            'learning' => match(true) {
                $rand <= 10 => 1, // Again
                $rand <= 30 => 2, // Hard
                $rand <= 70 => 3, // Good
                default => 4,     // Easy
            },
            'review' => match(true) {
                $rand <= 5 => 1,
                $rand <= 15 => 2,
                $rand <= 80 => 3,
                default => 4,
            },
            'mature' => match(true) {
                $rand <= 3 => 1,
                $rand <= 8 => 2,
                $rand <= 85 => 3,
                default => 4,
            },
            default => 3,
        };
    }

    /**
     * Create study sessions for a deck
     */
    private function createStudySessions(User $user, Deck $deck, array $cardCounts): void
    {
        // Create sessions for the past 30 days
        for ($i = 30; $i >= 0; $i--) {
            // Not every day has a session
            if (rand(1, 100) > 70) continue;

            $date = now()->subDays($i);
            $cardsStudied = rand(5, 30);
            $newCards = rand(0, min($cardCounts['new'], 10));
            $reviewTimeSeconds = $cardsStudied * rand(5, 15);
            $correctReviews = (int) ($cardsStudied * fake()->randomFloat(2, 0.70, 0.95));
            $incorrectReviews = $cardsStudied - $correctReviews;

            StudySession::create([
                'user_id' => $user->id,
                'deck_id' => $deck->id,
                'session_date' => $date,
                'cards_studied' => $cardsStudied,
                'new_cards' => $newCards,
                'review_time_seconds' => $reviewTimeSeconds,
                'correct_reviews' => $correctReviews,
                'incorrect_reviews' => $incorrectReviews,
                'accuracy_percentage' => round(($correctReviews / $cardsStudied) * 100, 2),
            ]);
        }
    }

    /**
     * Create a parent deck with child decks
     */
    private function createParentDeckStructure(User $user): void
    {
        $this->command->info('Creating parent deck structure...');

        $parentDeck = Deck::create([
            'user_id' => $user->id,
            'name' => 'Programming Fundamentals',
            'description' => 'A comprehensive collection of programming topics',
        ]);

        // Create child decks
        $childDecks = [
            [
                'name' => 'Algorithms',
                'description' => 'Common algorithms and their implementations',
                'cards' => [
                    ['front' => 'What is Big O notation?', 'back' => 'A way to describe the performance or complexity of an algorithm in terms of input size'],
                    ['front' => 'What is a binary search?', 'back' => 'An efficient algorithm for finding an item in a sorted array by repeatedly dividing the search interval in half'],
                    ['front' => 'What is the time complexity of binary search?', 'back' => 'O(log n)'],
                    ['front' => 'What is bubble sort?', 'back' => 'A simple sorting algorithm that repeatedly steps through the list, compares adjacent elements and swaps them if they are in wrong order'],
                    ['front' => 'What is the time complexity of quicksort?', 'back' => 'O(n log n) average case, O(n²) worst case'],
                ],
            ],
            [
                'name' => 'Data Structures',
                'description' => 'Fundamental data structures',
                'cards' => [
                    ['front' => 'What is a stack?', 'back' => 'A Last-In-First-Out (LIFO) data structure where elements are added and removed from the same end'],
                    ['front' => 'What is a queue?', 'back' => 'A First-In-First-Out (FIFO) data structure where elements are added at one end and removed from the other'],
                    ['front' => 'What is a linked list?', 'back' => 'A linear data structure where elements are stored in nodes, each pointing to the next node'],
                    ['front' => 'What is a hash table?', 'back' => 'A data structure that maps keys to values using a hash function for fast lookup'],
                    ['front' => 'What is a binary tree?', 'back' => 'A tree data structure where each node has at most two children, referred to as left and right child'],
                ],
            ],
        ];

        foreach ($childDecks as $childDeckData) {
            $childDeck = Deck::create([
                'user_id' => $user->id,
                'parent_id' => $parentDeck->id,
                'name' => $childDeckData['name'],
                'description' => $childDeckData['description'],
            ]);

            // Create cards for child deck
            foreach ($childDeckData['cards'] as $cardData) {
                $card = Card::create([
                    'deck_id' => $childDeck->id,
                    'user_id' => $user->id,
                    'front' => $cardData['front'],
                    'back' => $cardData['back'],
                    'card_type' => 'basic',
                ]);

                // Create learning state for these cards
                $this->createLearningCardState($card, $user);
            }

            $this->command->info("  ✓ Created child deck: {$childDeckData['name']} with " . count($childDeckData['cards']) . " cards");
        }
    }

    /**
     * Generate a random hex color
     */
    private function generateRandomColor(): string
    {
        $colors = [
            '#FF6B6B', '#4ECDC4', '#45B7D1', '#FFA07A', '#98D8C8',
            '#F7DC6F', '#BB8FCE', '#85C1E2', '#F8B739', '#52B788',
            '#AED9E0', '#FAA0A0', '#B4A7D6', '#FFD93D', '#6BCF7F',
        ];

        return $colors[array_rand($colors)];
    }
}

