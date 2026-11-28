# martnl.nl – personal website

My freelance website: a fast, hand-written portfolio site presenting my work on Android apps, websites, dashboards and API integrations.

## Features

- Static HTML/CSS/JS pages (home, work, services, skills, contact).
- PHP contact form endpoint (`api/contact.php`).
- AI chat assistant endpoint (`api/chat.php`) that calls the Anthropic API; the API key is read from a server-side `.env` file that is not in this repository.
- SEO basics: sitemap, robots.txt and `.htaccess` with HTTPS and caching rules.

## Run

Serve the folder with any PHP-capable web server, for example `php -S localhost:8000`.

## Configuration

Secrets are not part of this repository. Signing keys, `.env` files and `local.properties` / `key.properties` must be created locally.

## Author

Built by **Martin** ([martnl.nl](https://www.martnl.nl)), freelance developer for Android apps, websites, dashboards and API integrations.

## License

Source code is shared for portfolio purposes. All rights reserved; please contact me before reusing it.
