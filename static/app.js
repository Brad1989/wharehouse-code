/**
 * Static preview app using localStorage to mimic backend features.
 * Data model:
 * - products: [{id, sku, name}]
 * - locations: [{id, name, address, terms_agreed, signer_name, agreed_at, signature_data}]
 * - inventory: [{id, location_id, product_id, quantity}]
 */

const store = {
  products: [],
  locations: [],
  inventory: [],
};

function loadStore() {
  const data = JSON.parse(localStorage.getItem("warehouse_store") || "{}");
  store.products = data.products || [];
  store.locations = data.locations || [];
  store.inventory = data.inventory || [];
}

function saveStore() {
  localStorage.setItem("warehouse_store", JSON.stringify(store));
}

function flash(msg, type = "success") {
  const el = document.getElementById("flash");
  el.innerHTML = `<div class="flash-item ${type}">${msg}</div>`;
  setTimeout(() => { el.innerHTML = ""; }, 3000);
}

function nextId(arr) {
  return arr.length ? Math.max(...arr.map(x => x.id)) + 1 : 1;
}

function findProductBySKU(sku) {
  return store.products.find(p => p.sku === sku);
}

function findProductById(id) {
  return store.products.find(p => p.id === id);
}

function findLocationById(id) {
  return store.locations.find(l => l.id === id);
}

function getInventory(locationId) {
  return store.inventory.filter(inv => inv.location_id === locationId);
}

function addOrUpdateInventory(locationId, productId, qty) {
  let inv = store.inventory.find(i => i.location_id === locationId && i.product_id === productId);
  if (inv) inv.quantity += qty;
  else {
    inv = { id: nextId(store.inventory), location_id: locationId, product_id: productId, quantity: qty };
    store.inventory.push(inv);
  }
  saveStore();
}

function deleteInventory(invId) {
  store.inventory = store.inventory.filter(i => i.id !== invId);
  saveStore();
}

function renderProducts() {
  const tbody = document.querySelector("#products-table tbody");
  tbody.innerHTML = "";
  store.products.sort((a, b) => a.sku.localeCompare(b.sku)).forEach(p => {
    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${p.sku}</td>
      <td>${p.name}</td>
      <td><button data-del-product="${p.id}" class="danger">Delete</button></td>
    `;
    tbody.appendChild(tr);
  });

  // Update datalist for SKU selection
  const dl = document.getElementById("product-skus");
  dl.innerHTML = "";
  store.products.forEach(p => {
    const opt = document.createElement("option");
    opt.value = p.sku;
    opt.textContent = p.name;
    dl.appendChild(opt);
  });
}

function renderLocations() {
  const q = document.getElementById("search-location").value.trim().toLowerCase();
  const tbody = document.querySelector("#locations-table tbody");
  tbody.innerHTML = "";
  store.locations
    .filter(l => l.name.toLowerCase().includes(q))
    .sort((a, b) => a.name.localeCompare(b.name))
    .forEach(l => {
      const tr = document.createElement("tr");
      const termsText = l.terms_agreed
        ? `Agreed by ${l.signer_name} on ${l.agreed_at ? new Date(l.agreed_at).toLocaleDateString() : ""}`
        : "Not agreed";
      tr.innerHTML = `
        <td><a href="#" data-open-location="${l.id}">${l.name}</a></td>
        <td>${l.address || ""}</td>
        <td>${termsText}</td>
        <td><button data-del-location="${l.id}" class="danger">Delete</button></td>
      `;
      tbody.appendChild(tr);
    });
}

function renderLocationDetail(locationId) {
  const l = findLocationById(locationId);
  if (!l) return;

  document.getElementById("location-detail").classList.remove("hidden");
  document.getElementById("location-title").textContent = `Location: ${l.name}`;
  document.getElementById("location-address").textContent = `Address: ${l.address || "-"}`;

  // Terms status
  const status = document.getElementById("terms-status");
  const form = document.getElementById("terms-form");
  const preview = document.getElementById("signature-preview");
  if (l.terms_agreed) {
    form.classList.add("hidden");
    preview.classList.remove("hidden");
    status.textContent = `Agreed by ${l.signer_name} on ${new Date(l.agreed_at).toLocaleString()}`;
    preview.innerHTML = l.signature_data
      ? `<img src="${l.signature_data}" alt="Signature" style="max-width:300px;border:1px solid #ccc;">`
      : "";
  } else {
    form.classList.remove("hidden");
    preview.classList.add("hidden");
    status.textContent = "Not agreed";
  }

  // Inventory table
  const tbody = document.querySelector("#inventory-table tbody");
  tbody.innerHTML = "";
  getInventory(locationId).forEach(inv => {
    const p = findProductById(inv.product_id);
    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${p ? p.sku : "?"}</td>
      <td>${p ? p.name : "?"}</td>
      <td>${inv.quantity}</td>
      <td><button data-del-inv="${inv.id}" class="danger">Delete</button></td>
    `;
    tbody.appendChild(tr);
  });

  // Bind add inventory
  document.getElementById("add-inventory").onclick = () => {
    const sku = document.getElementById("inv-sku").value.trim();
    const qty = parseInt(document.getElementById("inv-qty").value, 10) || 0;
    const p = findProductBySKU(sku);
    if (!p) return flash("Product not found with given SKU.", "error");
    addOrUpdateInventory(l.id, p.id, qty);
    renderLocationDetail(l.id);
    flash("Inventory updated.");
  };

  document.getElementById("export-inventory").onclick = () => exportInventoryCSV();

  // Delete inventory
  document.querySelectorAll("[data-del-inv]").forEach(btn => {
    btn.onclick = () => {
      deleteInventory(parseInt(btn.getAttribute("data-del-inv"), 10));
      renderLocationDetail(l.id);
      flash("Inventory entry deleted.");
    };
  });

  // Close
  document.getElementById("close-location").onclick = () => {
    document.getElementById("location-detail").classList.add("hidden");
  };
}

/* CSV helpers */
function downloadCSV(filename, rows, headers) {
  const output = [headers.join(",")].concat(rows.map(r => r.map(v => {
    const s = String(v ?? "");
    const needsQuotes = s.includes(",") || s.includes("\n") || s.includes("\"");
    return needsQuotes ? `"${s.replace(/"/g, '""')}"` : s;
  }).join(","))).join("\n");
  const blob = new Blob([output], { type: "text/csv;charset=utf-8;" });
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = filename;
  a.click();
  URL.revokeObjectURL(url);
}

function exportProductsCSV() {
  const rows = store.products.sort((a,b)=>a.id-b.id).map(p => [p.id, p.sku, p.name]);
  downloadCSV("products.csv", rows, ["id", "sku", "name"]);
}

function exportLocationsCSV() {
  const rows = store.locations.sort((a,b)=>a.id-b.id).map(l => [
    l.id, l.name, l.address || "", true, l.terms_agreed, l.signer_name || "",
    l.agreed_at ? new Date(l.agreed_at).toISOString() : ""
  ]);
  downloadCSV("locations.csv", rows, ["id", "name", "address", "active", "terms_agreed", "signer_name", "agreed_at"]);
}

function exportInventoryCSV() {
  const rows = store.inventory.map(inv => {
    const loc = findLocationById(inv.location_id);
    const prod = findProductById(inv.product_id);
    return [inv.location_id, loc?.name || "", inv.product_id, prod?.sku || "", prod?.name || "", inv.quantity];
  });
  downloadCSV("inventory.csv", rows, ["location_id","location_name","product_id","product_sku","product_name","quantity"]);
}

/* Signature pad setup */
let signaturePad;
function setupSignaturePad() {
  const canvas = document.getElementById("signature-pad");
  if (!canvas) return;
  const ratio = Math.max(window.devicePixelRatio || 1, 1);
  canvas.width = 500 * ratio;
  canvas.height = 200 * ratio;
  canvas.style.width = "500px";
  canvas.style.height = "200px";
  const ctx = canvas.getContext("2d");
  ctx.scale(ratio, ratio);
  signaturePad = new SignaturePad(canvas, { backgroundColor: "rgba(255,255,255,1)" });

  document.getElementById("clear-signature").onclick = () => signaturePad.clear();
  document.getElementById("save-signature").onclick = () => {
    if (signaturePad.isEmpty()) return alert("Please provide a signature first.");
    alert("Signature saved. You may submit the form.");
  };
}

/* Terms submission */
function bindTermsSubmit(currentLocationId) {
  const btn = document.getElementById("submit-terms");
  btn.onclick = () => {
    const agree = document.getElementById("agree-checkbox").checked;
    const signerName = document.getElementById("signer-name").value.trim();
    if (!agree || !signerName) return flash("You must agree and provide your name.", "error");
    if (!signaturePad || signaturePad.isEmpty()) return flash("Please provide and save your signature.", "error");
    const dataUrl = signaturePad.toDataURL("image/png");
    const loc = findLocationById(currentLocationId);
    loc.terms_agreed = true;
    loc.signer_name = signerName;
    loc.agreed_at = new Date().toISOString();
    loc.signature_data = dataUrl;
    saveStore();
    flash("Terms accepted.");
    renderLocationDetail(currentLocationId);
  };
}

/* Products import (Excel via SheetJS) */
async function importProductsFromExcel(file) {
  const data = await file.arrayBuffer();
  const wb = XLSX.read(data, { type: "array" });
  const sheetName = wb.SheetNames[0];
  const sheet = wb.Sheets[sheetName];
  const rows = XLSX.utils.sheet_to_json(sheet);
  let added = 0, updated = 0;
  rows.forEach(row => {
    const name = String(row["Name"] || "").trim();
    const sku = String(row["SKU"] || "").trim();
    if (!name || !sku) return;
    const existing = store.products.find(p => p.sku === sku);
    if (existing) {
      if (existing.name !== name) {
        existing.name = name;
        updated++;
      }
    } else {
      store.products.push({ id: nextId(store.products), name, sku });
      added++;
    }
  });
  saveStore();
  renderProducts();
  flash(`Import complete. Added ${added}, Updated ${updated}.`);
}

/* Admin stats */
function renderAdmin() {
  document.getElementById("stat-total-products").textContent = store.products.length;
  document.getElementById("stat-total-locations").textContent = store.locations.length;
  const totalQty = store.inventory.reduce((sum, i) => sum + i.quantity, 0);
  document.getElementById("stat-total-qty").textContent = totalQty;

  const tbody = document.querySelector("#admin-table tbody");
  tbody.innerHTML = "";
  store.locations.sort((a,b)=>a.name.localeCompare(b.name)).forEach(loc => {
    const invs = store.inventory.filter(i => i.location_id === loc.id);
    const distinctProducts = new Set(invs.map(i => i.product_id)).size;
    const qty = invs.reduce((sum, i) => sum + i.quantity, 0);
    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>${loc.name}</td>
      <td>${distinctProducts}</td>
      <td>${qty}</td>
      <td>${loc.terms_agreed ? "Yes" : "No"}</td>
    `;
    tbody.appendChild(tr);
  });
}

/* Navigation */
function showView(view) {
  document.querySelectorAll("section.section").forEach(sec => sec.classList.add("hidden"));
  document.getElementById(`view-${view}`).classList.remove("hidden");
  if (view === "products") renderProducts();
  if (view === "locations") renderLocations();
  if (view === "admin") renderAdmin();
}

function bindEvents() {
  // Nav
  document.querySelectorAll("header nav a").forEach(a => {
    a.onclick = (e) => {
      e.preventDefault();
      const view = a.getAttribute("data-view");
      showView(view);
    };
  });

  // Locations
  document.getElementById("add-location").onclick = () => {
    const name = document.getElementById("loc-name").value.trim();
    const address = document.getElementById("loc-address").value.trim();
    if (!name) return flash("Location name is required.", "error");
    if (store.locations.find(l => l.name === name)) return flash("Location with this name already exists.", "error");
    store.locations.push({ id: nextId(store.locations), name, address, terms_agreed: false, signer_name: "", agreed_at: "", signature_data: "" });
    saveStore();
    document.getElementById("loc-name").value = "";
    document.getElementById("loc-address").value = "";
    renderLocations();
    flash("Location added.");
  };

  document.getElementById("search-location").oninput = () => renderLocations();

  document.getElementById("export-locations").onclick = exportLocationsCSV;

  document.querySelector("#locations-table tbody").onclick = (e) => {
    const openId = e.target.getAttribute("data-open-location");
    const delId = e.target.getAttribute("data-del-location");
    if (openId) {
      const id = parseInt(openId, 10);
      renderLocationDetail(id);
      setupSignaturePad();
      bindTermsSubmit(id);
    }
    if (delId) {
      const id = parseInt(delId, 10);
      store.locations = store.locations.filter(l => l.id !== id);
      store.inventory = store.inventory.filter(i => i.location_id !== id);
      saveStore();
      renderLocations();
      flash("Location deleted.");
    }
  };

  // Products
  document.getElementById("add-product").onclick = () => {
    const name = document.getElementById("prod-name").value.trim();
    const sku = document.getElementById("prod-sku").value.trim();
    if (!name || !sku) return flash("Name and SKU are required.", "error");
    if (store.products.find(p => p.sku === sku)) return flash("SKU already exists.", "error");
    store.products.push({ id: nextId(store.products), name, sku });
    saveStore();
    document.getElementById("prod-name").value = "";
    document.getElementById("prod-sku").value = "";
    renderProducts();
    flash("Product added.");
  };

  document.getElementById("products-table").onclick = (e) => {
    const delId = e.target.getAttribute("data-del-product");
    if (delId) {
      const id = parseInt(delId, 10);
      store.products = store.products.filter(p => p.id !== id);
      store.inventory = store.inventory.filter(i => i.product_id !== id);
      saveStore();
      renderProducts();
      flash("Product deleted.");
    }
  };

  document.getElementById("import-products").onclick = () => {
    const file = document.getElementById("prod-file").files[0];
    if (!file) return flash("No file selected.", "error");
    importProductsFromExcel(file);
  };

  document.getElementById("export-products").onclick = exportProductsCSV;

  // Admin exports
  document.getElementById("export-products-admin").onclick = exportProductsCSV;
  document.getElementById("export-locations-admin").onclick = exportLocationsCSV;
  document.getElementById("export-inventory-admin").onclick = exportInventoryCSV;
}

function init() {
  loadStore();
  bindEvents();
  renderProducts();
  renderLocations();
  renderAdmin();
  showView("locations");
}

document.addEventListener("DOMContentLoaded", init);