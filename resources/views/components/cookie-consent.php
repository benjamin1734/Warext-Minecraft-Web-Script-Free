<section class="cookie-consent" data-cookie-consent hidden aria-labelledby="cookie-consent-title">
  <div class="cookie-consent__panel">
    <div class="cookie-consent__copy">
      <p class="cookie-consent__eyebrow"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t68e8d0f44e1b', 'Gizliliğin'), ENT_QUOTES, 'UTF-8') ?></p>
      <h2 id="cookie-consent-title"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra6.t2235207a25d6', 'Çerez tercihlerini yönet'), ENT_QUOTES, 'UTF-8') ?></h2>
      <p>Siteyi çalıştırmak için gerekli çerezleri kullanıyoruz. İsteğe bağlı ölçüm ve tanıtım çerezlerini sen seçebilirsin.</p>
      <a href="/sayfa/gizlilik"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra2.t0c87b70a9e1d', 'Gizlilik bilgileri'), ENT_QUOTES, 'UTF-8') ?></a>
    </div>
    <div class="cookie-consent__actions" data-cookie-actions>
      <button class="ui-button ui-button--secondary" type="button" data-cookie-necessary><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t21ebcb149350', 'Yalnızca gerekli'), ENT_QUOTES, 'UTF-8') ?></button>
      <button class="ui-button ui-button--secondary" type="button" data-cookie-customize aria-expanded="false" aria-controls="cookie-consent-options"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra5.t3643a7d49c9a', 'Tercihleri seç'), ENT_QUOTES, 'UTF-8') ?></button>
      <button class="ui-button ui-button--primary" type="button" data-cookie-accept><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra3.t70a2199be5cd', 'Hepsini kabul et'), ENT_QUOTES, 'UTF-8') ?></button>
    </div>
    <form class="cookie-consent__options" id="cookie-consent-options" data-cookie-options hidden>
      <label class="cookie-consent__option"><input type="checkbox" checked disabled><span><strong>Gerekli</strong><small>Güvenlik, oturum ve tercihlerin kaydı. Her zaman açık.</small></span></label>
      <label class="cookie-consent__option"><input type="checkbox" name="analytics"><span><strong>Ölçüm</strong><small>Site kullanımını anlamaya yardımcı olan isteğe bağlı çerezler.</small></span></label>
      <label class="cookie-consent__option"><input type="checkbox" name="marketing"><span><strong>Tanıtım</strong><small>Tanıtım ve kampanya içeriklerini ölçmek için kullanılan isteğe bağlı çerezler.</small></span></label>
      <button class="ui-button ui-button--primary" type="submit"><?= htmlspecialchars(\Warext\MinecraftWeb\Support\StudioText::text($theme ?? [], 'copyextra4.t407ab622440a', 'Seçimlerimi kaydet'), ENT_QUOTES, 'UTF-8') ?></button>
    </form>
  </div>
</section>
