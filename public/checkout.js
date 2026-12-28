(() => {
  const money = n => "NPR " + Number(n || 0).toLocaleString("en-IN");
  const readCart = () => {
    try { const value = JSON.parse(localStorage.getItem("wh_cart") || "[]"); return Array.isArray(value) ? value : []; }
    catch { return []; }
  };
  const cart = readCart();
  const itemsBox = document.getElementById("checkoutItems");
  const totalBox = document.getElementById("checkoutTotal");
  const form = document.getElementById("guestCheckoutForm");
  const button = document.getElementById("placeOrderButton");
  const message = document.getElementById("checkoutMessage");
  const client = window.supabase?.createClient(window.WH_CONFIG?.url || "", window.WH_CONFIG?.key || "");
  const total = cart.reduce((sum, item) => sum + Number(item.price) * Number(item.qty), 0);

  if (!cart.length) {
    itemsBox.textContent = "Your bag is empty. Please browse the collection and add an item first.";
    totalBox.textContent = money(0);
    form.hidden = true;
    return;
  }
  itemsBox.replaceChildren(...cart.map(item => {
    const row = document.createElement("div");
    const name = document.createElement("span");
    const price = document.createElement("b");
    name.textContent = (item.name || "Furniture item") + " × " + Number(item.qty);
    price.textContent = money(Number(item.price) * Number(item.qty));
    row.append(name, price);
    return row;
  }));
  totalBox.textContent = money(total);

  form.addEventListener("submit", async event => {
    event.preventDefault();
    if (!client) { message.textContent = "Checkout is temporarily unavailable. Please contact our team by phone."; return; }
    const data = new FormData(form);
    const customerName = String(data.get("customer_name") || "").trim();
    const phone = String(data.get("phone") || "").trim();
    const address = String(data.get("delivery_address") || "").trim();
    if (customerName.length < 2 || phone.length < 7 || address.length < 8) {
      message.textContent = "Please check your name, phone number and complete delivery address.";
      return;
    }
    button.disabled = true;
    button.textContent = "Placing order…";
    message.textContent = "Checking stock and submitting your order…";
    const { data: orderId, error } = await client.rpc("place_order", {
      p_customer_name: customerName,
      p_phone: phone,
      p_delivery_address: address,
      p_items: cart.map(item => ({ product_id: String(item.id), quantity: Number(item.qty) }))
    });
    if (error) {
      message.textContent = error.message || "We could not place your order. Please try again.";
      button.disabled = false;
      button.textContent = "Place order ↗";
      return;
    }
    localStorage.removeItem("wh_cart");
    document.getElementById("checkoutPanel").innerHTML =
      '<p class="eyebrow">ORDER RECEIVED</p><h2>Thank you for choosing MK Furniture.</h2><p class="muted">Your order has been submitted successfully. Our team will contact you to confirm the details and delivery.</p><div class="checkout-lines"><div><span>Order reference</span><b id="orderReference"></b></div><div><span>Order total</span><b>' + money(total) + '</b></div></div><a class="button button-dark" href="/">Continue shopping ↗</a><p class="muted">Please keep your order reference for follow-up.</p>';
    document.getElementById("orderReference").textContent = String(orderId);
  });
})();