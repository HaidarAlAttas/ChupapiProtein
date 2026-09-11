document.addEventListener("DOMContentLoaded", () => {
  loadProducts();
  loadUser();
  loadCart();
});

// ======================
// 🛍️ PRODUCTS
// ======================
function loadProducts() {
  const container = document.getElementById("product-list");
  if (!container) return;

  container.innerHTML = `
    <div class="col-12 text-center py-5">
      <div class="spinner-border text-danger" role="status"></div>
      <p class="text-muted mt-3">Loading products...</p>
    </div>`;

  fetch("/protein-shop/php/get_products.php")
    .then((res) => {
      if (!res.ok) throw new Error("Failed to load products");
      return res.json();
    })
    .then((data) => {
      if (!data || !data.length) {
        container.innerHTML = `<div class="col-12 text-center text-muted py-5">No products available.</div>`;
        return;
      }

      let html = "";
      data.forEach((product) => {
        html += `
          <div class="col">
            <div class="product-card card h-100">
              <img src="/protein-shop/${product.image}" class="card-img-top" alt="${product.name}">
              <div class="card-body d-flex flex-column">
                <p class="brand-text mb-1">${product.brand}</p>
                <h5 class="card-title">${product.name}</h5>
                <p class="price-text mb-3">RM ${parseFloat(product.price).toFixed(2)}</p>
                <div class="mt-auto d-grid gap-2">
                  <button class="btn btn-primary btn-sm" onclick="addToCart(${product.id})">
                    🛒 Add to Cart
                  </button>
                  <a href="product.html?id=${product.id}" class="btn btn-outline-dark btn-sm">
                    View Details
                  </a>
                </div>
              </div>
            </div>
          </div>
        `;
      });

      container.innerHTML = html;
    })
    .catch((err) => {
      console.error(err);
      if (container) container.innerHTML = `<div class="col-12 text-center text-danger py-5">Error loading products.</div>`;
    });
}

// ======================
// 🛒 ADD TO CART
// ======================
function addToCart(productId) {
  fetch("/protein-shop/php/session_check.php")
    .then((res) => res.json())
    .then((session) => {
      if (!session.loggedIn) {
        const choice = confirm("You must login first.\n\nOK = Login\nCancel = Register");
        window.location.href = choice ? "login.html" : "register.html";
        return;
      }

      const formData = new URLSearchParams();
      formData.append("id", productId);
      formData.append("size", "default");
      formData.append("quantity", "1");

      fetch("/protein-shop/php/add_to_cart.php", {
        method: "POST",
        body: formData,
      })
        .then((res) => res.text())
        .then((msg) => alert(msg))
        .catch((err) => console.error(err));
    });
}

// ======================
// 👤 USER NAVBAR
// ======================
function loadUser() {
  fetch("/protein-shop/php/session_check.php")
    .then((res) => res.json())
    .then((data) => {
      const userBox   = document.getElementById("user-box");
      const loginBtn  = document.getElementById("login-btn");
      const logoutBtn = document.getElementById("logout-btn");
      if (!userBox) return;

      if (data.loggedIn) {
        userBox.textContent = "👤 " + data.username;
        if (loginBtn)  loginBtn.style.display  = "none";
        if (logoutBtn) logoutBtn.style.display = "inline-block";
      } else {
        userBox.textContent = "";
        if (loginBtn)  loginBtn.style.display  = "inline-block";
        if (logoutBtn) logoutBtn.style.display = "none";
      }
    })
    .catch((err) => console.error("User load error:", err));
}

// ======================
// 🔐 LOGOUT
// ======================
function logout() {
  fetch("/protein-shop/php/logout.php")
    .then(() => {
      alert("Logged out successfully");
      window.location.href = "index.html";
    })
    .catch((err) => console.error("Logout error:", err));
}

// ======================
// 🛒 CART
// ======================
function loadCart() {
  const container  = document.getElementById("cart-items");
  const totalBox   = document.getElementById("total");
  const checkoutBox = document.getElementById("checkout-box");

  if (!container) return;

  fetch("/protein-shop/php/get_cart.php")
    .then((res) => {
      if (!res.ok) throw new Error("Failed to fetch cart data");
      return res.json();
    })
    .then((data) => {
      container.innerHTML = "";
      let total = 0;

      if (!data || !data.length) {
        container.innerHTML = `
          <div class="text-center text-muted py-5">
            <div style="font-size:3rem;">🛒</div>
            <p class="mt-2 mb-0 fw-semibold">Your cart is empty</p>
            <a href="index.html" class="btn btn-primary mt-3">Start Shopping</a>
          </div>`;
        if (totalBox)    totalBox.textContent = "0.00";
        return;
      }

      let html = "";
      data.forEach((item) => {
        const price    = parseFloat(item.price || 0);
        const qty      = parseInt(item.quantity || 1);
        const subtotal = price * qty;
        total += subtotal;

        html += `
          <div class="cart-item d-flex justify-content-between align-items-center">
            <div>
              <h6 class="fw-semibold mb-1">${item.name}</h6>
              <small class="text-muted">Size: ${item.size || "-"} &nbsp;|&nbsp; Qty: ${qty}</small>
            </div>
            <div class="text-end">
              <p class="fw-bold mb-1 text-success">RM ${subtotal.toFixed(2)}</p>
              <button class="btn btn-sm btn-outline-danger" onclick="removeItem(${item.id})">Remove</button>
            </div>
          </div>`;
      });

      container.innerHTML = html;
      if (totalBox) totalBox.textContent = total.toFixed(2);
    })
    .catch((err) => console.error("Cart error:", err));
}

// ======================
// ❌ REMOVE ITEM
// ======================
function removeItem(id) {
  fetch(`/protein-shop/php/remove_cart.php?id=${id}`)
    .then(() => loadCart())
    .catch((err) => console.error("Remove item error:", err));
}

// ======================
// 💳 CHECKOUT
// ======================
function checkout() {
  fetch("/protein-shop/php/checkout.php")
    .then((res) => res.text())
    .then((msg) => {
      alert(msg);
      loadCart();
    })
    .catch((err) => console.error("Checkout error:", err));
}

// ======================
// 📜 ORDER HISTORY
// ======================
function loadHistory() {
  const container = document.getElementById("order-history");
  if (!container) return;

  fetch("/protein-shop/php/get_orders.php")
    .then((res) => res.json())
    .then((data) => {
      if (!data.length) {
        container.innerHTML = `<div class="text-center text-muted py-5">
          <div style="font-size:3rem;">📦</div>
          <p class="mt-2">No past orders found.</p>
          <a href="index.html" class="btn btn-primary">Shop Now</a>
        </div>`;
        return;
      }

      let html = "";
      data.forEach((order) => {
        const items    = JSON.parse(order.items);
        const itemList = items.map((i) => `${i.quantity}× ${i.name} (${i.size})`).join("<br>");

        html += `
          <div class="bg-white rounded-3 shadow-sm p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="fw-bold mb-0">Order #${order.id}</h6>
              <span class="badge bg-success">${order.status}</span>
            </div>
            <p class="text-muted small mb-1">${new Date(order.order_date).toLocaleString()}</p>
            <p class="fw-bold text-success mb-2">Total: RM ${parseFloat(order.total).toFixed(2)}</p>
            <hr class="my-2">
            <p class="small mb-0 text-muted">${itemList}</p>
          </div>`;
      });

      container.innerHTML = html;
    })
    .catch((err) => console.error("History error:", err));
}
