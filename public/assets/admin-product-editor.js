(() => {
  document.querySelectorAll('[data-product-editor]').forEach(form => {
    const discount = form.querySelector('[data-product-discount-toggle]');
    const discountFields = form.querySelector('[data-product-discount-fields]');
    const basePrice = form.querySelector('[data-product-base-price]');
    const stockMode = form.querySelector('#product-stock-mode');
    const stockFields = form.querySelector('[data-product-stock-fields]');
    const server = form.querySelector('[name="server_id"]');
    const category = form.querySelector('[data-product-category]');
    const refresh = () => {
      if (discount && discountFields && basePrice) {
        discountFields.hidden = !discount.checked;
        basePrice.hidden = discount.checked;
        const normalInput = basePrice.querySelector('input');
        if (normalInput) normalInput.required = !discount.checked;
        discountFields.querySelectorAll('input').forEach(input => { input.required = discount.checked; });
      }
      if (stockMode && stockFields) {
        stockFields.hidden = stockMode.value !== 'finite';
        const quantity = stockFields.querySelector('input');
        if (quantity) quantity.required = stockMode.value === 'finite';
      }
      if (server && category) {
        const selected = server.value;
        for (const option of category.options) {
          if (!option.value) continue;
          option.hidden = !!selected && option.dataset.serverId !== selected && option.dataset.serverId !== '0';
        }
        if (category.selectedOptions[0]?.hidden) category.value = '';
      }
    };
    discount?.addEventListener('change', refresh);
    stockMode?.addEventListener('change', refresh);
    server?.addEventListener('change', refresh);
    refresh();
  });
})();
