# Shadowfall

**A dark fantasy RPG built with Laravel and Livewire.**

Shadowfall is a browser-based dark fantasy RPG where players explore a dangerous world, fight enemies, collect equipment, complete quests, and progress through increasingly challenging regions.

The project focuses on clean architecture, action-based game logic, automated testing, and an interactive RPG experience.

## Screenshots

### Tavern

![Tavern](docs/screenshots/tavern.png)

### World Map

<!-- ![World Map](docs/screenshots/world-map.png) -->

### Combat

![Combat](docs/screenshots/combat.png)

## Features

- **World Exploration** – Explore five interconnected regions, each with unique enemies, locations, and challenges.
- **Turn-Based Combat** – Fight enemies using character stats, equipment bonuses, abilities, and active effects.
- **Enemy System** – Encounter different enemy types with individual stats, behaviors, and abilities.
- **Character Progression** – Gain experience, level up, and improve your hero.
- **Equipment System** – Obtain weapons and armor with different stat bonuses and special effects.
- **Quests** – Discover and complete quests throughout the world.
- **In-Game Shop** – Purchase equipment and healing items using earned gold.
- **Difficulty Settings** – Choose between Easy, Normal, and Hard difficulty levels.
- **Persistent Game State** – Game progress, character stats, equipment, and quest progress are stored in the database.

## World

The world of Shadowfall consists of five regions:

- The Forsaken Coast
- The Drowned Marches
- The Hollowwood
- The Cursed Highlands
- The Ashen Dominion

Each region offers different encounters and challenges, with powerful regional bosses guarding progression.

## Tech Stack

**Backend**

- PHP 8.4
- Laravel 13
- Livewire 4
- MySQL

**Frontend**

- Tailwind CSS 4
- Alpine.js
- Vite 8

**Testing**

- Pest 5
- PHPUnit 13

## Requirements

- PHP 8.3 or higher
- Composer
- Node.js and npm
- MySQL

## Installation

Clone the repository:

```bash
git clone https://github.com/aantanaskovic/shadowfall.git
cd shadowfall
```

Create your environment file:

```bash
cp .env.example .env
```

Configure your database connection in the `.env` file before continuing.

Create the MySQL database:

```sql
CREATE DATABASE shadowfall;
```

Install dependencies, generate the application key, run migrations, and build frontend assets:

```bash
composer run setup
```

Seed the database:

```bash
php artisan db:seed
```

This seeds the enemy templates and creates a demo account when running in the local environment:

| Field    | Value                 |
| -------- | --------------------- |
| Name     | Shadowfall Adventurer |
| Email    | demo@shadowfall.local |
| Password | shadowfall-demo       |

Start the development server:

```bash
composer run dev
```

Register a new account or use the local demo account. After logging in, create a game and then create your hero to begin your adventure.

## Testing

Run the automated test suite:

```bash
composer run test
```

## License

This project is currently provided without a declared repository license.
