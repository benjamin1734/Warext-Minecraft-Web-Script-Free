# Warext Default Tema Geliştirici Paketi

Bu paket, Warext üzerinde varsayılan tema yapısını ve sistem belirteç sözleşmesini içerir.

- `theme.json` — Tema kimliği (`key`), ad (`name`), sürüm (`version`) ve `capabilities` (`global_hero`, `no_core_css` vb.).
- `settings.schema.json` — Tema Stüdyosu ayar alanları.
- `views/` — Tema görünüm geçersiz kılmaları.
- Sistem ayarları (site adı, `%logo%`, `%favicon%`, `%brand_short%`, `%tagline%`, `%server_ip%`) **Sistem Ayarları → Site Kimliği & Marka** bölümünden temadan bağımsız yönetilir ve `Warext\MinecraftWeb\View\Theme\ThemeSdk` üzerinden erişilebilir.
