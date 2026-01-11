# Database Seeders

This directory contains database seeders for development and testing.

## UserSeeder

Creates default users for development and testing purposes.

### Default Users

#### Test User
- **Email:** `test@example.com`
- **Password:** `password`
- **Name:** Test User

#### Admin User
- **Email:** `admin@example.com`
- **Password:** `password`
- **Name:** Admin User

## DeckAndCardSeeder

Creates realistic flashcard decks with cards, tags, and fake progress data for testing purposes.

### What It Creates

#### 8 Main Topic Decks
1. **Spanish Vocabulary** - 15 cards with essential Spanish phrases
2. **JavaScript Fundamentals** - 10 cards covering core JS concepts
3. **World Capitals** - 12 cards with country capitals
4. **Medical Terminology** - 10 cards with medical terms
5. **React Hooks** - 10 cards about React Hooks
6. **Python Data Structures** - 10 cards on Python data structures
7. **SQL Basics** - 10 cards covering fundamental SQL
8. **Biology 101** - 10 cards on basic biology concepts

#### 1 Parent Deck Structure
- **Programming Fundamentals** (parent)
  - Algorithms (5 cards)
  - Data Structures (5 cards)

### Generated Data

For each deck, the seeder creates:

- ✅ **Cards** with realistic front/back content (87 total cards)
- 🏷️ **Tags** with random colors for organization
- 📊 **Card States** with realistic progress:
  - 20% New cards (not yet studied)
  - 15% Learning cards (recently started, 1-3 reviews)
  - 35% Review cards (actively reviewing, 4-15 reviews)
  - 30% Mature cards (well-learned, 15-50 reviews)
- 📝 **Review Logs** (up to 20 per card) with:
  - Realistic rating distribution
  - Varying review durations
  - FSRS algorithm parameters (stability, difficulty, retrievability)
  - State transitions
- 📈 **Study Sessions** for the past 30 days with:
  - Cards studied per session
  - Review time tracking
  - Accuracy percentages
  - New vs review card counts

### Realistic Progress Simulation

The seeder intelligently creates different card states:

- **New Cards**: No progress, due immediately
- **Learning Cards**: 1-3 reviews, short intervals, due soon
- **Review Cards**: 4-15 reviews, moderate intervals, mixed due dates
- **Mature Cards**: 15-50+ reviews, long intervals (10-60 days), mostly not due

### Example Usage

```bash
# Run all seeders (users + decks)
php artisan migrate:fresh --seed

# Run only the deck seeder (requires users to exist first)
php artisan db:seed --class=DeckAndCardSeeder

# Using Docker/Sail
./vendor/bin/sail artisan migrate:fresh --seed
```

### Testing the Data

After seeding, you can test the endpoints:

```bash
# Login first
TOKEN=$(curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password"}' | jq -r '.token')

# Get all decks
curl http://localhost:8000/api/decks \
  -H "Authorization: Bearer $TOKEN"

# Get cards from a deck
curl http://localhost:8000/api/decks/{deck_id}/cards \
  -H "Authorization: Bearer $TOKEN"

# Get due cards
curl http://localhost:8000/api/cards/due \
  -H "Authorization: Bearer $TOKEN"

# Get study statistics
curl http://localhost:8000/api/statistics/study \
  -H "Authorization: Bearer $TOKEN"
```

## Running Seeders

### Seed the database
```bash
php artisan db:seed
```

### Seed specific seeder
```bash
php artisan db:seed --class=UserSeeder
```

### Fresh migration with seeding
```bash
php artisan migrate:fresh --seed
```

### Using Docker/Sail
```bash
./vendor/bin/sail artisan migrate:fresh --seed
```

## Using with Authentication

After seeding, you can login using:

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password"
  }'
```

Or for the admin user:

```bash
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "password"
  }'
```

## Security Note

⚠️ **IMPORTANT:** These are development credentials only.

- DO NOT use these credentials in production
- Change the default password in production environments
- Consider using environment variables for seeder credentials

## Creating Additional Seeders

```bash
php artisan make:seeder YourSeederName
```

Then add it to `DatabaseSeeder.php`:

```php
public function run(): void
{
    $this->call([
        UserSeeder::class,
        YourSeederName::class,
    ]);
}
```

