# Free Minecraft Web Script for Server Communities | Warext

**Warext Minecraft Web Script Free** is a free, open-source, self-hosted Minecraft community website and store script. Build a website for your Minecraft server with an admin panel for accounts, server listings, news, announcements, pages, products, orders, payments, and community settings.

[Download the latest Free release](https://github.com/benjamin1734/Warext-Minecraft-Web-Script-Free/releases/latest) · [Installation guide](docs/installation.md) · [Report a bug](https://github.com/benjamin1734/Warext-Minecraft-Web-Script-Free/issues) · [Warext portfolio](https://www.portfolio.warext.com/)

> Ücretsiz ve açık kaynaklı Minecraft sunucu web sitesi scripti. Kendi hosting hesabına kur, sunucunu ve topluluk siteni yönet.

## Features

- Community website with a configurable homepage, server directory and status display, news, announcements, and static pages
- Accounts with registration, sign-in, email verification, password reset, two-factor authentication, Minecraft username linking, and player skins
- Store catalog, cart, checkout, player inventory, order history, and Minecraft delivery integration
- iyzico card payments and administrator-reviewed bank transfers. Payment credentials and bank details are configured by the site owner
- Admin roles, notifications, API settings, integrations, language packages, and module controls
- Built-in Turkish and English translations plus external JSON language packages
- Self-hosted on your PHP and MySQL/MariaDB hosting

The Free edition does not include Pro-only forum and suggestions, support tickets, reward games, vote rewards, coupons, gift cards, player wallet transfers, player activity tools, or advanced Minecraft command and role synchronization. Pro links in Free lead to the product information page.

## Quick installation

1. Download the latest FULL package from [GitHub Releases](https://github.com/benjamin1734/Warext-Minecraft-Web-Script-Free/releases/latest).
2. Upload the archive contents to your hosting account. Point the web server document root to the package's public/ directory.
3. Open https://your-domain.example/install and enter the site URL, database details, and first administrator account.
4. Finish the installer and keep the installation lock file it creates.
5. Sign in to the admin panel, configure your Minecraft server, then add community content and store products.
6. In production, use HTTPS, set APP_DEBUG=false, and back up your database and uploads regularly.

See the [installation documentation](docs/installation.md) for hosting setup and troubleshooting.

## Requirements

- PHP >=8.4.26 <8.5.0 or >=8.5.11
- MySQL or MariaDB with PDO MySQL support
- PHP extensions: pdo_mysql, mbstring, openssl, curl, fileinfo, filter, session, tokenizer, xml, dom, intl, sodium, and zip
- Web server configured for public/ and write access to application storage as requested by the installer

## Releases and updates

Use the FULL ZIP for a fresh installation. For an existing site, download the UPDATE ZIP matching your installed version. Read the release notes and back up your database and uploaded files before updating.

The current Free release is **1.0.46**. The [latest release page](https://github.com/benjamin1734/Warext-Minecraft-Web-Script-Free/releases/latest) contains downloads, SHA-256 checksum files, and change notes.

## Security

Never publish database passwords, payment keys, OAuth secrets, or production environment files. Report security issues privately through the repository's security reporting options.

## License and required attribution

Warext code is distributed under the [MIT License](LICENSE). Keep the footer attribution “This site was designed and developed by benjamin17.” and its link to https://www.portfolio.warext.com/.

## Languages

### Türkçe

Warext Minecraft Web Script Free, Minecraft sunucuları için ücretsiz, açık kaynaklı ve kendi hosting hesabına kurulabilen bir web sitesi scriptidir. Yönetim panelinden sunucu listesini, ana sayfayı, haber ve duyuruları, sayfaları, kullanıcı profillerini, mağazayı, siparişleri ve ödeme ayarlarını yönetebilirsin. Kurulum için PHP, MySQL/MariaDB ve gerekli PHP eklentileri gerekir.

**Kurulum özeti:** En yeni FULL ZIP’i indir, dosyaları hosting hesabına yükle, web kökünü public/ dizinine yönlendir ve /install sihirbazını aç. Güncellemede mevcut sürümünle eşleşen UPDATE ZIP’ini kullan. Sürüm notları ve checksum dosyaları GitHub Releases sayfasında bulunur.

### English

Warext Minecraft Web Script Free is a free, open-source Minecraft website script for server communities. It is self-hosted and includes an administration panel for community pages, accounts, server listings, news, announcements, a store, orders, and supported payment settings. Install it on PHP hosting with MySQL or MariaDB. Use the latest FULL package for a new installation and the matching UPDATE package for an existing installation.

## Project links

- [Latest Free release and downloads](https://github.com/benjamin1734/Warext-Minecraft-Web-Script-Free/releases/latest)
- [All releases](https://github.com/benjamin1734/Warext-Minecraft-Web-Script-Free/releases)
- [Installation documentation](docs/installation.md)
- [Issues and feature requests](https://github.com/benjamin1734/Warext-Minecraft-Web-Script-Free/issues)
- [Warext developer portfolio](https://www.portfolio.warext.com/)

