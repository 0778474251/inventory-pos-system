function addToCart() {
    const productId = document.getElementById("product_id").value;
    const qty = document.getElementById("qty").value;

    fetch("cart_action.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `action=add&product_id=${encodeURIComponent(productId)}&qty=${encodeURIComponent(qty)}`
    })
    .then(() => loadCart())
    .catch(err => console.error("Add to cart failed:", err));
}

function loadCart() {
    fetch("cart_action.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "action=view"
    })
    .then(res => res.text())
    .then(html => {
        document.getElementById("cart").innerHTML = html;
    })
    .catch(err => console.error("Load cart failed:", err));
}

function checkout() {
    fetch("checkout.php")
        .then(res => res.text())
        .then(msg => {
            alert(msg);
            location.reload();
        })
        .catch(err => console.error("Checkout failed:", err));
}

// Load cart on page start
loadCart();
