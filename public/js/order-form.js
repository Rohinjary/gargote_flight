document.addEventListener("DOMContentLoaded", () => {
  const lines = document.querySelector("#order-lines");
  const template = document.querySelector("#order-line-template");
  const addButton = document.querySelector("#add-order-line");

  if (!lines || !template || !addButton) {
    return;
  }

  const status = document.createElement("p");
  status.className = "text-muted";
  status.setAttribute("aria-live", "polite");
  addButton.after(status);

  const refreshLines = () => {
    const rows = [...lines.querySelectorAll("[data-order-line]")];

    rows.forEach((row, index) => {
      row.querySelector("legend").textContent = `Ligne ${index + 1}`;

      const product = row.querySelector('select[name="product_id[]"]');
      const productLabel = row.querySelector('label[for^="order-product-"]');
      const quantity = row.querySelector('input[name="quantity[]"]');
      const quantityLabel = row.querySelector('label[for^="order-quantity-"]');
      const productError = row.querySelector('[id^="order-product-error-"]');
      const quantityError = row.querySelector('[id^="order-quantity-error-"]');

      product.id = `order-product-${index}`;
      productLabel.htmlFor = product.id;
      quantity.id = `order-quantity-${index}`;
      quantityLabel.htmlFor = quantity.id;

      if (productError) {
        productError.id = `order-product-error-${index}`;
        product.setAttribute("aria-describedby", productError.id);
      }

      if (quantityError) {
        quantityError.id = `order-quantity-error-${index}`;
        quantity.setAttribute("aria-describedby", quantityError.id);
      }

      row.querySelector("[data-remove-order-line]").disabled = rows.length === 1;
    });

    status.textContent = `${rows.length} ligne(s) dans la commande.`;
  };

  addButton.addEventListener("click", () => {
    const fragment = template.content.cloneNode(true);
    lines.append(fragment);
    refreshLines();
    lines.querySelector("[data-order-line]:last-child select").focus();
  });

  lines.addEventListener("click", (event) => {
    const removeButton = event.target.closest("[data-remove-order-line]");
    if (!removeButton || lines.querySelectorAll("[data-order-line]").length === 1) {
      return;
    }

    const row = removeButton.closest("[data-order-line]");
    row.remove();
    refreshLines();
  });

  refreshLines();
});
