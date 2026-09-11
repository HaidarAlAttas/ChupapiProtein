// ==========================
// 🔍 URL QUERY HELPER
// ==========================
function getQueryParam(param) {
  return new URLSearchParams(window.location.search).get(param);
}

// ==========================
// 🎨 RENDER PRODUCT PAGE
// ==========================
document.addEventListener("DOMContentLoaded", () => {
  const productId = getQueryParam("id");
  const container = document.getElementById("product-details");

  if (!productId) {
    container.innerHTML = `<p class="text-danger text-center my-5 fs-5">⚠️ Product not found.</p>`;
    return;
  }

  fetch(`/protein-shop/php/get_product.php?id=${productId}`)
    .then((res) => {
      if (!res.ok) throw new Error("Product fetch failed");
      return res.json();
    })
    .then((product) => {
      if (!product || product.error) {
        container.innerHTML = `<p class="text-danger text-center my-5 fs-5">Product not found.</p>`;
        return;
      }

      container.innerHTML = `
        <div class="row justify-content-center">
          <div class="col-lg-10">
            <div class="card border-0 shadow rounded-4 overflow-hidden">
              <div class="row g-0">

                <!-- IMAGE -->
                <div class="col-md-5 bg-light d-flex align-items-center justify-content-center p-4">
                  <img src="/protein-shop/${product.image}"
                       class="product-detail-img"
                       alt="${product.name}">
                </div>

                <!-- INFO -->
                <div class="col-md-7 p-4 d-flex flex-column justify-content-center">
                  <p class="text-muted small mb-1 text-uppercase fw-semibold">${product.brand}</p>
                  <h2 class="fw-bold mb-1">${product.name}</h2>
                  <h3 class="text-success fw-bold mb-3">RM ${parseFloat(product.price).toFixed(2)}</h3>
                  <p class="text-muted mb-3">${product.description || "No description available."}</p>

                  <hr>

                  <div class="row g-3 mb-4">
                    <div class="col-6">
                      <label class="form-label fw-semibold">Size</label>
                      <select id="size" class="form-select">
                        <option>1kg</option>
                        <option>2kg</option>
                        <option>5kg</option>
                      </select>
                    </div>
                    <div class="col-6">
                      <label class="form-label fw-semibold">Quantity</label>
                      <input id="quantity" type="number" class="form-control" value="1" min="1" max="99">
                    </div>
                  </div>

                  <button id="add-to-cart-btn" class="btn btn-primary w-100 py-2 fw-bold mb-2">
                    🛒 Add to Cart
                  </button>
                  <a href="index.html" class="btn btn-outline-dark w-100 fw-semibold">← Back to Store</a>
                </div>

              </div>
            </div>
          </div>
        </div>
      `;

      document
        .getElementById("add-to-cart-btn")
        .addEventListener("click", () => addToCart(product.id));
    })
    .catch((err) => {
      console.error(err);
      container.innerHTML = `<p class="text-danger text-center my-5 fs-5">Error loading product.</p>`;
    });
});

// ==========================
// 🛒 ADD TO CART
// ==========================
function addToCart(productId) {
  fetch("/protein-shop/php/session_check.php")
    .then((res) => res.json())
    .then((session) => {
      if (!session.loggedIn) {
        const choice = confirm("You must login first.\n\nPress OK to Login\nPress Cancel to Register");
        window.location.href = choice ? "login.html" : "register.html";
        return;
      }

      const size     = document.getElementById("size").value;
      const quantity = document.getElementById("quantity").value;

      const body = new URLSearchParams();
      body.append("id", productId);
      body.append("size", size);
      body.append("quantity", quantity);

      const btn = document.getElementById("add-to-cart-btn");
      btn.textContent = "Adding...";
      btn.disabled = true;

      fetch("/protein-shop/php/add_to_cart.php", {
        method: "POST",
        body: body,
      })
        .then((res) => res.text())
        .then((message) => {
          alert(message);
          btn.textContent = "🛒 Add to Cart";
          btn.disabled = false;
        })
        .catch((err) => {
          console.error("Add to cart error:", err);
          alert("Failed to add product to cart.");
          btn.textContent = "🛒 Add to Cart";
          btn.disabled = false;
        });
    })
    .catch((err) => console.error("Session check error:", err));
}
