/* ===================== PRODUCTOS (se cargan desde API PHP) ===================== */
let allProducts  = [];   // todos los cargados desde la BD
let catalogItems = [];   // los que muestra el catálogo actual
let catalogSection = ''; // sección activa del catálogo

/* ===================== SAFE LOCALSTORAGE (compatibilidad con navegadores que bloquean storage) ===================== */
const safeStorage = {
  get(key, fallback = null) {
    try { const v = localStorage.getItem(key); return v !== null ? v : fallback; }
    catch(e) { return fallback; }
  },
  set(key, value) {
    try { localStorage.setItem(key, value); } catch(e) {}
  },
  remove(key) {
    try { localStorage.removeItem(key); } catch(e) {}
  }
};

/* ===================== ESTADO ===================== */
let cart        = (() => { try { return JSON.parse(safeStorage.get('nicky_cart', '[]')) || []; } catch(e) { return []; } })();
let cartOpen    = false;
let currentProd = null;
let selSize     = '';
let wishlist    = (() => { try { return new Set(JSON.parse(safeStorage.get('nicky_wish', '[]'))); } catch(e) { return new Set(); } })();

/* ===================== INIT ===================== */
document.addEventListener('DOMContentLoaded', () => {
  refreshCart();
  startCountdown();
  loadFeatured();
  initCategoryPages();
  checkSession();
  initAdSlider();
});

/* ===================== PERFIL Y SESIÓN ===================== */
async function checkSession() {
  try {
    const res = await fetch('../includes/api_usuario.php');
    if (!res.ok) return;
    const data = await res.json();
    
    if (data.logged_in) {
      const btn = document.getElementById('btnPerfil');
      btn.href = '#';
      btn.innerHTML = data.nombre.charAt(0).toUpperCase();
      btn.classList.add('avatar-circle');
      
      document.getElementById('profileName').textContent = data.nombre;
      
      if (data.is_admin) {
        const dropdown = document.getElementById('profileDropdown');
        const adminLinkHTML = `
          <div class="dropdown-divider"></div>
          <a href="login_admin.php" class="dropdown-item">
            <i>🛠️</i> Panel de Administración
          </a>
        `;
        // Insertarlo antes de Cerrar sesión
        dropdown.insertAdjacentHTML('afterbegin', adminLinkHTML);
      }
      
      // Toggle dropdown on click
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        const dropdown = document.getElementById('profileDropdown');
        dropdown.classList.toggle('show');
      });

      // Close dropdown when clicking outside
      document.addEventListener('click', (e) => {
        if (!document.getElementById('profileWrapper').contains(e.target)) {
          document.getElementById('profileDropdown').classList.remove('show');
        }
      });
    }
  } catch (e) {
    console.error('Error verificando sesión:', e);
  }
}

function confirmarBorrarCuenta() {
  if (confirm('¿Estás seguro de que deseas eliminar tu cuenta permanentemente? Esta acción no se puede deshacer y perderás tu acceso y lista de deseos.')) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '../includes/borrar_cuenta.php';
    document.body.appendChild(form);
    form.submit();
  }
}

/* ===================== API ===================== */
async function fetchProducts(filters = {}) {
  try {
    let url = 'api_productos.php';
    const params = new URLSearchParams(filters);
    if (params.toString()) url += '?' + params.toString();
    const res = await fetch(url);
    if (!res.ok) throw new Error('API error');
    const data = await res.json();
    if (data.error) throw new Error(data.error);
    return data;
  } catch (e) {
    console.error('Error cargando productos:', e);
    return [];
  }
}

/* Normaliza los datos de la API al formato que usa la UI */
function normalize(p) {
  // Mapear categorias del formato BD al formato de filtro
  const catMap = { 'Hombre':'hombre','Mujer':'mujer','Zapatillas':'zapatillas','Accesorios':'accesorios' };
  const cat = catMap[p.category] || p.category?.toLowerCase() || 'general';

  // Parsear tallas: si viene como string "38,39" o JSON array
  let sizes = ['Único'];
  if (p.talla) {
    try { sizes = JSON.parse(p.talla); } 
    catch { sizes = p.talla.split(',').map(s => s.trim()).filter(Boolean); }
  }
  if (!sizes.length) sizes = ['Único'];

  // Imagen: si ya es URL completa la usamos, si no, construimos la ruta de assets
  let img = p.image || '';
  if (!img.startsWith('http') && !img.startsWith('/')) {
    img = '../assets/img/' + (p.image || 'placeholder.jpg');
  }

  return {
    id:            p.id,
    name:          p.name  || p.nombre || 'Producto',
    price:         parseFloat(p.precio_oferta || p.price || p.precio || 0),
    originalPrice: (p.es_oferta || p.precio_oferta) ? parseFloat(p.price || p.precio || 0) : parseFloat(p.originalPrice || p.price || 0),
    rating:        parseFloat(p.rating || 4.5),
    reviews:       parseInt(p.reviews  || 0),
    category:      cat,
    badge:         (p.es_oferta || p.badge === 'OFERTA' || p.precio_oferta) ? 'OFERTA' : (p.badge || null),
    marca:         p.marca || 'Nicky',
    image:         img,
    sizes:         sizes,
    stock:         parseInt(p.stock || 0),
    color:         p.color || 'Único',
    es_oferta:     (p.es_oferta == 1 || p.badge === 'OFERTA' || p.precio_oferta) ? 1 : 0
  };
}

/* ===================== CARGA DESTACADOS (HOME) ===================== */
async function loadFeatured() {
  const raw = await fetchProducts();
  allProducts = raw.map(normalize);

  // Si no hay datos en BD mostramos fallback estático
  if (!allProducts.length) allProducts = STATIC_PRODUCTS;

  renderGrid('featuredGrid', allProducts.slice(0, 8));
}

/* ===================== NAVEGACIÓN ===================== */
function showSection(section) {
  const home    = document.getElementById('section-home');
  const catalog = document.getElementById('section-catalog');

  document.querySelectorAll('.nav-link').forEach(a =>
    a.classList.toggle('active', a.dataset.section === section)
  );

  if (section === 'home') {
    home.style.display    = 'block';
    catalog.style.display = 'none';
    return;
  }

  home.style.display    = 'none';
  catalog.style.display = 'block';
  catalogSection = section;

  // Forzar visibilidad de elementos fade-up dentro del catálogo
  catalog.querySelectorAll('.fade-up').forEach(el => el.classList.add('visible'));

  document.getElementById('catalogTitle').textContent =
    section.charAt(0).toUpperCase() + section.slice(1);

  // Reiniciar filtros visuales
  document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('filterAll')?.classList.add('active');
  document.getElementById('sortSelect').value = 'default';

  loadCatalog(section);
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function showBrand(brand) {
  const home    = document.getElementById('section-home');
  const catalog = document.getElementById('section-catalog');

  document.querySelectorAll('.nav-link').forEach(a => a.classList.remove('active'));

  home.style.display    = 'none';
  catalog.style.display = 'block';
  catalogSection = 'brand';

  // Forzar visibilidad de elementos fade-up dentro del catálogo
  catalog.querySelectorAll('.fade-up').forEach(el => el.classList.add('visible'));

  document.getElementById('catalogTitle').textContent = 'Marca: ' + brand;

  // Reiniciar filtros visuales
  document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('filterAll')?.classList.add('active');
  document.getElementById('sortSelect').value = 'default';

  loadCatalogBrand(brand);
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function loadCatalog(section) {
  document.getElementById('catalogGrid').innerHTML = '<div class="loading-spinner">Cargando productos...</div>';

  let items;
  if (allProducts.length > 0) {
    items = section === 'ofertas'
      ? allProducts.filter(p => p.es_oferta === 1 || p.badge === 'OFERTA')
      : allProducts.filter(p => p.category.toLowerCase() === section.toLowerCase());
  } else {
    const raw = section === 'ofertas'
      ? await fetchProducts({ ofertas: 1 })
      : await fetchProducts({ categoria: section });
    items = raw.map(normalize);
    allProducts = await fetchProducts().then(res => res.map(normalize));
  }

  catalogItems = items;
  document.getElementById('catalogCount').textContent = `${items.length} producto${items.length !== 1 ? 's' : ''}`;
  renderGrid('catalogGrid', items);
}

async function loadCatalogBrand(brand) {
  document.getElementById('catalogGrid').innerHTML =
    '<div class="loading-spinner">Cargando productos…</div>';

  let items;
  if (allProducts.length) {
    items = allProducts.filter(p => p.marca.toLowerCase() === brand.toLowerCase());
  } else {
    const raw = await fetchProducts({ marca: brand });
    allProducts = raw.length ? raw.map(normalize) : STATIC_PRODUCTS.filter(p => p.marca?.toLowerCase() === brand.toLowerCase() || p.badge?.toLowerCase() === brand.toLowerCase());
    items = allProducts.filter(p => p.marca.toLowerCase() === brand.toLowerCase() || p.badge?.toLowerCase() === brand.toLowerCase());
  }

  catalogItems = items;
  document.getElementById('catalogCount').textContent =
    `${items.length} producto${items.length !== 1 ? 's' : ''}`;
  renderGrid('catalogGrid', items);
}

/* ===================== FILTROS CATÁLOGO ===================== */
function setCatalogFilter(type) {
  document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
  event.target.classList.add('active');

  let items = [];
  if (catalogSection === 'brand') {
    const brand = document.getElementById('catalogTitle').textContent.replace('Marca: ', '');
    items = allProducts.filter(p => p.marca.toLowerCase() === brand.toLowerCase() || p.badge?.toLowerCase() === brand.toLowerCase());
  } else if (catalogSection === 'ofertas') {
    items = allProducts.filter(p => p.es_oferta === 1 || p.badge === 'OFERTA');
  } else {
    items = allProducts.filter(p => p.category.toLowerCase() === catalogSection.toLowerCase());
  }

  if (type === 'oferta') {
    items = items.filter(p => p.es_oferta === 1 || p.badge === 'OFERTA');
  }
  
  catalogItems = items;
  document.getElementById('catalogCount').textContent = `${items.length} producto${items.length !== 1 ? 's' : ''}`;
  renderGrid('catalogGrid', items);
}

function sortCatalog(val) {
  const items = [...catalogItems];
  if (val === 'price-asc')  items.sort((a, b) => a.price - b.price);
  if (val === 'price-desc') items.sort((a, b) => b.price - a.price);
  if (val === 'rating')     items.sort((a, b) => b.rating - a.rating);
  renderGrid('catalogGrid', items);
}

/* ===================== BÚSQUEDA AUTOCOMPLETADO ===================== */
function toggleSearch() {
  const bar = document.getElementById('searchBar');
  const visible = bar.style.display !== 'none';
  bar.style.display = visible ? 'none' : 'flex';
  bar.style.alignItems = 'center';
  
  if (!visible) {
    document.getElementById('searchInput').focus();
  } else {
    document.getElementById('searchSuggestions').classList.remove('show');
    document.getElementById('searchInput').value = '';
  }
}

function handleSearchInput(query) {
  const q = query.toLowerCase().trim();
  const suggestionsBox = document.getElementById('searchSuggestions');
  
  if (!q) {
    suggestionsBox.classList.remove('show');
    return;
  }
  
  const items = allProducts.length ? allProducts : STATIC_PRODUCTS;
  const results = items.filter(p =>
    p.name.toLowerCase().includes(q) || p.category.toLowerCase().includes(q) || p.marca.toLowerCase().includes(q)
  ).slice(0, 5); // Mostrar máximo 5 sugerencias
  
  if (results.length === 0) {
    suggestionsBox.innerHTML = '<div style="padding: 15px; color: var(--muted); font-size: 0.9rem;">No se encontraron resultados</div>';
  } else {
    suggestionsBox.innerHTML = results.map(p => `
      <a href="producto.php?id=${p.id}" class="suggestion-item">
        <img src="${p.image}" class="suggestion-img" alt="${p.name}">
        <div class="suggestion-info">
          <div class="suggestion-name">${p.name}</div>
          <div style="font-size: 0.75rem; color: var(--muted);">${p.marca}</div>
        </div>
        <div class="suggestion-price">$${p.price.toFixed(2)}</div>
      </a>
    `).join('');
  }
  
  suggestionsBox.classList.add('show');
}

/* ===================== RENDER GRID ===================== */
function renderGrid(id, items) {
  const el = document.getElementById(id);
  if (!el) return;
  if (!items.length) {
    el.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:#888;padding:3rem 0">No hay productos en esta categoría.</p>';
    return;
  }
  el.innerHTML = items.map(cardHTML).join('');
}

function cardHTML(p) {
  const disc = p.originalPrice
    ? Math.round(((p.originalPrice - p.price) / p.originalPrice) * 100) : null;
  const stars = [1,2,3,4,5].map(i =>
    `<span class="${i <= Math.floor(p.rating) ? 'star-on' : 'star-off'}">★</span>`
  ).join('');

  return `
  <div class="product-card" onclick="openModal(${p.id})" id="pcard-${p.id}">
    <div class="card-img-wrap">
      <img class="card-img" src="${p.image}" alt="${p.name}" loading="lazy"
           onerror="this.src='https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=400'"/>
      ${p.badge  ? `<span class="card-badge">${p.badge}</span>` : ''}
      ${disc     ? `<span class="card-discount">-${disc}%</span>` : ''}
    </div>
    <div class="card-body">
      <p class="card-cat">${p.marca} - ${p.category}</p>
      <h3 class="card-name" title="${p.name}">${p.name}</h3>
      <div class="card-stars">${stars}<span class="card-reviews">(${p.reviews})</span></div>
      <div class="card-prices">
        <span class="card-price">$${p.price.toFixed(2)}</span>
        ${p.originalPrice ? `<span class="card-original">$${p.originalPrice.toFixed(2)}</span>` : ''}
      </div>
      <button class="btn-primary" style="width:100%; margin-top:10px;" onclick="event.stopPropagation(); window.location.href='producto.php?id=${p.id}'">Ver Detalles</button>
    </div>
  </div>`;
}

/* ===================== CARRITO ===================== */
function toggleCart() {
  cartOpen = !cartOpen;
  document.getElementById('cartDrawer').classList.toggle('open', cartOpen);
  document.getElementById('cartBackdrop').classList.toggle('open', cartOpen);
  document.body.style.overflow = cartOpen ? 'hidden' : '';
}

function addToCart(id, size) {
  const p = allProducts.find(x => x.id === id) || STATIC_PRODUCTS.find(x => x.id === id);
  if (!p) return;
  const ex = cart.find(i => i.id === id && i.selectedSize === size);
  ex ? ex.qty++ : cart.push({...p, selectedSize: size, qty: 1});
  safeStorage.set('nicky_cart', JSON.stringify(cart));
  refreshCart();
}

function removeFromCart(id, size) {
  cart = cart.filter(i => !(i.id === id && i.selectedSize === size));
  safeStorage.set('nicky_cart', JSON.stringify(cart));
  refreshCart();
}

function changeQty(id, size, delta) {
  const item = cart.find(i => i.id === id && i.selectedSize === size);
  if (!item) return;
  item.qty += delta;
  if (item.qty <= 0) removeFromCart(id, size);
  else { safeStorage.set('nicky_cart', JSON.stringify(cart)); refreshCart(); }
}

function refreshCart() {
  const total = cart.reduce((s, i) => s + i.price * i.qty, 0);
  const count = cart.reduce((s, i) => s + i.qty, 0);

  const nb = document.getElementById('cartBadge');
  if (nb) { nb.style.display = count > 0 ? 'flex' : 'none'; nb.textContent = count; }
  const cb = document.getElementById('cartCountBadge');
  if (cb) { cb.style.display = count > 0 ? 'flex' : 'none'; cb.textContent = count; }

  // Sincronizar todos los badges de carrito en cualquier página
  document.querySelectorAll('.cart-badge').forEach(b => {
    b.style.display = count > 0 ? 'flex' : 'none';
    b.textContent = count;
  });

  const itemsEl  = document.getElementById('cartItems');
  const footerEl = document.getElementById('cartFooter');
  if (!itemsEl) return;

  if (!cart.length) {
    itemsEl.innerHTML = `<div class="cart-empty"><div style="font-size:3rem">🛍</div><p style="color:#888">Tu carrito está vacío</p><button class="btn-primary btn-sm" onclick="toggleCart()">Seguir comprando</button></div>`;
    if (footerEl) footerEl.style.display = 'none';
    return;
  }

  if (footerEl) footerEl.style.display = 'block';
  const sub = document.getElementById('cartSubtotal');
  const tot = document.getElementById('cartTotal');
  if (sub) sub.textContent = `$${total.toFixed(2)}`;
  if (tot) tot.textContent = `$${total.toFixed(2)}`;

  itemsEl.innerHTML = cart.map(it => `
    <div class="cart-item">
      <img class="cart-item-img" src="${it.image}" alt="${it.name}"
           onerror="this.src='https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=80'"/>
      <div class="cart-item-info">
        <p class="cart-item-name">${it.name}</p>
        <p class="cart-item-size">Talla: ${it.selectedSize}</p>
        <p class="cart-item-price">$${it.price.toFixed(2)}</p>
        <div class="cart-item-ctrl">
          <button class="qty-btn" onclick="changeQty(${it.id},'${it.selectedSize}',-1)">−</button>
          <span class="qty-val">${it.qty}</span>
          <button class="qty-btn" onclick="changeQty(${it.id},'${it.selectedSize}',1)">+</button>
          <button class="rm-btn"  onclick="removeFromCart(${it.id},'${it.selectedSize}')">🗑</button>
        </div>
      </div>
    </div>`).join('');
}

/* ===================== MODAL ===================== */
function openModal(id) {
  // Si la página no tiene el modal integrado (páginas estáticas), ir a producto.php
  const modalImg = document.getElementById('modalImage');
  if (!modalImg) {
    window.location.href = `producto.php?id=${id}`;
    return;
  }

  currentProd = allProducts.find(p => p.id === id) || STATIC_PRODUCTS.find(p => p.id === id);
  if (!currentProd) return;
  selSize = '';

  const p    = currentProd;
  const disc = p.originalPrice
    ? Math.round(((p.originalPrice - p.price) / p.originalPrice) * 100) : null;

  modalImg.src = p.image;
  document.getElementById('modalImage').alt             = p.name;
  document.getElementById('modalCategory').textContent  = p.category;
  document.getElementById('modalName').textContent      = p.name;
  document.getElementById('modalPrice').textContent     = `$${p.price.toFixed(2)}`;

  const orig = document.getElementById('modalOriginal');
  const dis  = document.getElementById('modalDiscount');
  if (p.originalPrice) {
    orig.textContent   = `$${p.originalPrice.toFixed(2)}`;
    dis.textContent    = `-${disc}%`;
    orig.style.display = 'inline';
    dis.style.display  = 'inline';
  } else {
    orig.style.display = 'none';
    dis.style.display  = 'none';
  }

  const badge = document.getElementById('modalBadge');
  badge.textContent   = p.badge || '';
  badge.style.display = p.badge ? 'inline' : 'none';

  const stars = [1,2,3,4,5].map(i =>
    `<span style="color:${i<=Math.floor(p.rating)?'#ff2d78':'#2a2a2a'}">★</span>`
  ).join('');
  document.getElementById('modalRating').innerHTML =
    `${stars} <span style="margin-left:6px">${p.rating} · ${p.reviews} reseñas</span>`;

  document.getElementById('sizesWrap').innerHTML = p.sizes.map(s =>
    `<button class="size-btn" onclick="selectSize(this,'${s}')">${s}</button>`
  ).join('');

  document.getElementById('sizeError').style.display = 'none';

  // Link a detalle completo (producto.php)
  const link = document.getElementById('modalProductLink');
  if (link && p.id) {
    link.href = `producto.php?id=${p.id}`;
    link.style.display = 'block';
  }

  const wb = document.getElementById('wishlistBtn');
  wb.textContent = wishlist.has(id) ? '♥' : '♡';
  wb.classList.toggle('active', wishlist.has(id));

  document.getElementById('modalBackdrop').classList.add('open');
  document.getElementById('modalOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeModal() {
  document.getElementById('modalBackdrop').classList.remove('open');
  document.getElementById('modalOverlay').classList.remove('open');
  document.body.style.overflow = '';
  currentProd = null;
  selSize     = '';
}

function selectSize(btn, size) {
  selSize = size;
  document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('selected'));
  btn.classList.add('selected');
  document.getElementById('sizeError').style.display = 'none';
}

function addToCartFromModal() {
  if (!selSize) {
    document.getElementById('sizeError').style.display = 'inline';
    return;
  }
  addToCart(currentProd.id, selSize);
  closeModal();
  if (!cartOpen) toggleCart();
}

function toggleWishlist() {
  if (!currentProd) return;
  const id  = currentProd.id;
  const btn = document.getElementById('wishlistBtn');
  if (wishlist.has(id)) {
    wishlist.delete(id);
    btn.textContent = '♡';
    btn.classList.remove('active');
  } else {
    wishlist.add(id);
    btn.textContent = '♥';
    btn.classList.add('active');
  }
  safeStorage.set('nicky_wish', JSON.stringify([...wishlist]));
}

/* ===================== MENÚ MÓVIL ===================== */
function toggleMobileMenu() {
  document.getElementById('navLinks').classList.toggle('open');
}
function closeMobileMenu() {
  document.getElementById('navLinks').classList.remove('open');
}

/* ===================== CUENTA REGRESIVA ===================== */
let cdH = 5, cdM = 47, cdS = 22;

function startCountdown() {
  const hEl = document.getElementById('cdHours');
  const mEl = document.getElementById('cdMinutes');
  const sEl = document.getElementById('cdSeconds');
  if (!hEl) return;
  setInterval(() => {
    cdS--;
    if (cdS < 0) { cdS = 59; cdM--; }
    if (cdM < 0) { cdM = 59; cdH--; }
    if (cdH < 0) { cdH = 5;  cdM = 59; cdS = 59; }
    hEl.textContent = String(cdH).padStart(2, '0');
    mEl.textContent = String(cdM).padStart(2, '0');
    sEl.textContent = String(cdS).padStart(2, '0');
  }, 1000);
}

/* ===================== PRODUCTOS ESTÁTICOS (fallback si la BD está vacía) ===================== */
const STATIC_PRODUCTS = [
  { id:101, name:'Air Force Neon Edition',  price:189, originalPrice:240, rating:4.8, reviews:312, category:'zapatillas', marca:'Nike', badge:'OFERTA', image:'https://images.unsplash.com/photo-1595341888016-a392ef81b7de?w=600&h=600&fit=crop', sizes:['38','39','40','41','42','43'] },
  { id:102, name:'Hoodie Phantom Drop',      price:129, originalPrice:null, rating:4.6, reviews:187, category:'hombre',     marca:'Nicky', badge:'NUEVO',  image:'https://images.unsplash.com/photo-1578768079052-aa76e52ff62e?w=600&h=600&fit=crop', sizes:['S','M','L','XL','XXL'] },
  { id:103, name:'Jordan Urban Street',      price:215, originalPrice:260, rating:4.9, reviews:445, category:'zapatillas', marca:'Nike', badge:'TOP',    image:'https://images.unsplash.com/photo-1618677831708-0e7fda3148b4?w=600&h=600&fit=crop', sizes:['38','39','40','41','42','43','44'] },
  { id:104, name:'Chaqueta Neon Rebel',      price:175, originalPrice:null, rating:4.5, reviews:98,  category:'hombre',     marca:'Adidas', badge:null,     image:'https://images.unsplash.com/photo-1565978771542-0db9ab9ad3de?w=600&h=600&fit=crop', sizes:['S','M','L','XL'] },
  { id:105, name:'Nike Purple Drift',        price:199, originalPrice:249, rating:4.7, reviews:256, category:'zapatillas', marca:'Nike', badge:'OFERTA', image:'https://images.unsplash.com/photo-1604671801908-6f0c6a092c05?w=600&h=600&fit=crop', sizes:['37','38','39','40','41','42'] },
  { id:106, name:'Gafas Night Vision',       price:89,  originalPrice:null, rating:4.4, reviews:73,  category:'accesorios', marca:'Puma', badge:'NUEVO',  image:'https://images.unsplash.com/photo-1776721891629-7b2d5f64a613?w=600&h=600&fit=crop', sizes:['Único'] },
  { id:107, name:'Hoodie Dark Angel',        price:115, originalPrice:null, rating:4.6, reviews:134, category:'mujer',      marca:'Vans', badge:null,     image:'https://images.unsplash.com/photo-1508216310976-c518daae0cdc?w=600&h=600&fit=crop', sizes:['XS','S','M','L','XL'] },
  { id:108, name:'Accs Night Out',           price:65,  originalPrice:90,  rating:4.3, reviews:55,  category:'accesorios', marca:'New Balance', badge:'OFERTA', image:'https://images.unsplash.com/photo-1623138599284-b4b305f22bf0?w=600&h=600&fit=crop', sizes:['Único'] },
];

/* ===================== PASARELA DE PAGO ===================== */
let currentPayStep = 1;
let subtotalGlobal = 0;
let discountAmt = 0;

function openPaymentGateway() {
  if (cart.length === 0) return alert('El carrito está vacío');
  document.getElementById('payBackdrop').classList.add('open');
  document.getElementById('payOverlay').classList.add('open');
  document.body.style.overflow = 'hidden';
  
  // Cerrar carrito
  cartOpen = false;
  document.getElementById('cartDrawer').classList.remove('open');
  document.getElementById('cartBackdrop').classList.remove('open');
  
  goToPayStep(1);
  updatePayTotal();
}

function closePayment() {
  document.getElementById('payBackdrop').classList.remove('open');
  document.getElementById('payOverlay').classList.remove('open');
  document.body.style.overflow = '';
}

function goToPayStep(step) {
  if (step === 2) {
    const n = document.getElementById('payNombre').value;
    const t = document.getElementById('payTelefono').value;
    const d = document.getElementById('payDistrito').value;
    const dir = document.getElementById('payDireccion').value;
    if (!n || !t || !d || !dir) return alert('Completa los campos obligatorios (*) de envío.');
  }
  
  if (step === 3) {
    const met = document.querySelector('input[name="metodoPago"]:checked').value;
    if (met === 'tarjeta') {
      const c = document.getElementById('cardNum').value.replace(/\s/g,'');
      if (c.length < 15) return alert('Número de tarjeta inválido');
    }
    prepareConfirmStep();
  }

  document.querySelectorAll('.pay-step').forEach(el => el.style.display = 'none');
  document.getElementById('payStep' + step).style.display = 'block';
  currentPayStep = step;
}

function togglePayMethod(method) {
  document.querySelectorAll('.pay-method-card').forEach(el => el.classList.remove('active'));
  document.getElementById('pm-' + method).classList.add('active');
  
  document.getElementById('payCardFields').style.display = method === 'tarjeta' ? 'block' : 'none';
  document.getElementById('payYappyInfo').style.display = method === 'yappy' ? 'block' : 'none';
  document.getElementById('payEfectivoInfo').style.display = method === 'efectivo' ? 'block' : 'none';
}

function updatePayTotal() {
  const subtotal = cart.reduce((s, i) => s + i.price * i.qty, 0);
  subtotalGlobal = subtotal;
  
  const envioSelect = document.getElementById('payEnvio');
  const envioCosto = parseFloat(envioSelect.value);
  
  const total = subtotal + envioCosto;
  
  const str = `<span>${cart.reduce((s,i)=>s+i.qty,0)} art.</span><span style="font-weight:700;color:var(--pink)">$${total.toFixed(2)}</span>`;
  document.getElementById('paySummaryMini').innerHTML = str;
  if(document.getElementById('paySummaryMini2')) document.getElementById('paySummaryMini2').innerHTML = str;
}

function prepareConfirmStep() {
  const itemsHtml = cart.map(i => `<div style="display:flex;justify-content:space-between;margin-bottom:4px;font-size:.85rem;color:var(--text)">
    <span>${i.qty}x ${i.name} (${i.selectedSize})</span>
    <span>$${(i.price * i.qty).toFixed(2)}</span>
  </div>`).join('');
  document.getElementById('confirmItems').innerHTML = itemsHtml;
  
  const envText = document.getElementById('payEnvio').options[document.getElementById('payEnvio').selectedIndex].text;
  document.getElementById('confirmEnvio').textContent = envText;
  
  const dir = `${document.getElementById('payDistrito').value}, ${document.getElementById('payProvincia').value}. ${document.getElementById('payDireccion').value}`;
  document.getElementById('confirmDireccion').textContent = `${document.getElementById('payNombre').value} (${document.getElementById('payTelefono').value}) - ${dir}`;
  
  const met = document.querySelector('input[name="metodoPago"]:checked').value;
  let pText = '';
  if (met === 'yappy') pText = 'Yappy (Banco General)';
  if (met === 'efectivo') pText = 'Efectivo';
  if (met === 'tarjeta') pText = 'Tarjeta terminada en ' + document.getElementById('cardNum').value.slice(-4);
  document.getElementById('confirmPago').textContent = pText;
  
  renderConfirmTotals();
}

async function applyDiscount() {
  const code = document.getElementById('discountCode').value.toUpperCase().trim();
  const msg = document.getElementById('discountMsg');
  if (!code) return;

  const FALLBACK_COUPONS = {
    NICKY10: { tipo: 'porcentaje', valor: 10 },
    NICKY15: { tipo: 'porcentaje', valor: 15 },
    NICKY20: { tipo: 'porcentaje', valor: 20 },
    NICKY40: { tipo: 'porcentaje', valor: 40 },
    BIENVENIDO25: { tipo: 'porcentaje', valor: 25 },
    STREET30: { tipo: 'porcentaje', valor: 30 },
    CLIENTEVIP: { tipo: 'porcentaje', valor: 30 },
    ENVIOGRATIS: { tipo: 'envio_gratis', valor: 0 },
    NIKE15: { tipo: 'porcentaje', valor: 15 },
    ADIDAS20: { tipo: 'porcentaje', valor: 20 },
    PUMA15: { tipo: 'porcentaje', valor: 15 },
    VANS10: { tipo: 'porcentaje', valor: 10 },
    NB20: { tipo: 'porcentaje', valor: 20 }
  };

  let coupon = null;
  try {
    const res = await fetch('api_cupones.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ codigo: code })
    });
    const data = await res.json();
    if (data.success && data.cupon) coupon = data.cupon;
  } catch (e) {
    // fallback local si no hay conexión a BD
  }
  if (!coupon && FALLBACK_COUPONS[code]) {
    coupon = FALLBACK_COUPONS[code];
  }

  if (coupon) {
    if (coupon.tipo === 'envio_gratis') {
      const envioCosto = parseFloat(document.getElementById('payEnvio').value || 0);
      discountAmt = envioCosto;
      msg.textContent = '¡Cupón ENVIOGRATIS aplicado! Envío sin costo.';
    } else if (coupon.tipo === 'monto_fijo') {
      discountAmt = Math.min(subtotalGlobal, parseFloat(coupon.valor));
      msg.textContent = `¡Descuento de $${parseFloat(coupon.valor).toFixed(2)} aplicado!`;
    } else {
      const pct = parseFloat(coupon.valor);
      discountAmt = subtotalGlobal * (pct / 100);
      msg.textContent = `¡Descuento del ${pct}% aplicado!`;
    }
    msg.style.color = '#4ade80';
    document.getElementById('discountLine').style.display = 'flex';
  } else {
    discountAmt = 0;
    msg.textContent = 'Código no válido o expirado';
    msg.style.color = '#ef4444';
    document.getElementById('discountLine').style.display = 'none';
  }
  renderConfirmTotals();
}

function renderConfirmTotals() {
  const envioCosto = parseFloat(document.getElementById('payEnvio').value);
  document.getElementById('confirmSubtotal').textContent = `$${subtotalGlobal.toFixed(2)}`;
  document.getElementById('confirmShip').textContent = `$${envioCosto.toFixed(2)}`;
  document.getElementById('confirmDiscount').textContent = `-$${discountAmt.toFixed(2)}`;
  
  const grandTotal = Math.max(0, subtotalGlobal - discountAmt + envioCosto);
  document.getElementById('confirmTotal').textContent = `$${grandTotal.toFixed(2)}`;
}

function formatCard(input) {
  let v = input.value.replace(/\\D/g, '');
  if (v.length > 16) v = v.slice(0,16);
  input.value = v.replace(/(\\d{4})/g, '$1 ').trim();
  document.getElementById('cardNumPreview').textContent = input.value || '•••• •••• •••• ••••';
  const first = v.charAt(0);
  let brand = 'VISA';
  if (first === '5') brand = 'MASTERCARD';
  if (first === '3') brand = 'AMEX';
  document.getElementById('cardBrandIcon').textContent = brand;
}

function formatExp(input) {
  let v = input.value.replace(/\\D/g, '');
  if (v.length > 4) v = v.slice(0,4);
  if (v.length > 2) v = v.slice(0,2) + '/' + v.slice(2);
  input.value = v;
  document.getElementById('cardExpPreview').textContent = v || 'MM/AA';
}

function submitOrder() {
  const btn = document.getElementById('submitOrderBtn');
  btn.disabled = true;
  btn.textContent = 'Procesando...';
  
  const envText = document.getElementById('payEnvio').options[document.getElementById('payEnvio').selectedIndex].text;
  const met = document.querySelector('input[name="metodoPago"]:checked').value;
  const correoVal = document.getElementById('payCorreo') ? document.getElementById('payCorreo').value : '';
  const cuponEl = document.getElementById('couponCode') || document.getElementById('discountCode');
  const cuponVal = cuponEl ? cuponEl.value.trim().toUpperCase() : '';
  
  const payload = {
    nombre: document.getElementById('payNombre').value,
    telefono: document.getElementById('payTelefono').value,
    correo: correoVal,
    provincia: document.getElementById('payProvincia').value,
    distrito: document.getElementById('payDistrito').value,
    direccion: document.getElementById('payDireccion').value,
    metodoEnvio: envText,
    metodoPago: met,
    codigo_cupon: cuponVal,
    cart: cart.map(i => ({
      id: i.id,
      nombre: i.name,
      talla: i.selectedSize || 'Única',
      precio: i.price,
      cantidad: i.qty || 1
    }))
  };

  fetch('../includes/procesar_compra.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      document.getElementById('successDetails').innerHTML = `
        <p><strong>N° Pedido:</strong> ${data.numero_pedido}</p>
        <p><strong>Total pagado:</strong> $${data.total ? data.total.toFixed(2) : document.getElementById('confirmTotal').textContent}</p>
        <p style="margin-top:1rem;font-size:.85rem;color:var(--muted)">Tu pedido ha sido registrado con éxito.</p>
        <p style="margin-top:.5rem;">
          <a href="factura.php?orden=${encodeURIComponent(data.numero_pedido)}" target="_blank" style="color:var(--pink);text-decoration:none;font-weight:bold;">
            📄 Ver / Descargar Factura
          </a>
        </p>
      `;
      goToPayStep(4);
      cart = [];
      safeStorage.remove('nicky_cart');
      refreshCart();
    } else {
      alert('Error: ' + data.message);
      btn.disabled = false;
      btn.textContent = '✅ Pagar Ahora';
    }
  })
  .catch(err => {
    console.error(err);
    alert('Error al procesar el pedido. Intenta nuevamente.');
    btn.disabled = false;
  });
}

/* ===================== PANEL PUBLICIDAD DINÁMICO ===================== */
let adSlideIndex = 0;
let adInterval = null;

function initAdSlider() {
  const slides = document.querySelectorAll('.ad-slide');
  const dots = document.querySelectorAll('.ad-dot');
  if (!slides.length) return;

  function showSlide(index) {
    slides.forEach(s => s.classList.remove('active'));
    if(dots.length) dots.forEach(d => d.classList.remove('active'));
    
    if(slides[index]) slides[index].classList.add('active');
    if(dots[index]) dots[index].classList.add('active');
  }

  function nextSlide() {
    adSlideIndex = (adSlideIndex + 1) % slides.length;
    showSlide(adSlideIndex);
  }

  adInterval = setInterval(nextSlide, 5000);

  dots.forEach((dot, i) => {
    dot.addEventListener('click', () => {
      clearInterval(adInterval);
      adSlideIndex = i;
      showSlide(adSlideIndex);
      adInterval = setInterval(nextSlide, 5000);
    });
  });
}

function copyToClipboard(text, btn) {
  navigator.clipboard.writeText(text).then(() => {
    const originalText = btn.textContent;
    btn.textContent = '¡Copiado!';
    btn.style.background = '#4ade80';
    btn.style.color = '#000';
    setTimeout(() => {
      btn.textContent = originalText;
      btn.style.background = '';
      btn.style.color = '';
    }, 2000);
  });
}

/* ===================== ANIMACIONES SCROLL ===================== */
function initScrollAnimations() {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target); // Solo animar una vez
      }
    });
  }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

  document.querySelectorAll('.fade-up').forEach(el => {
    observer.observe(el);
  });
}

/* ===================== PRUEBA SOCIAL (NOTIFICACIONES) ===================== */
const fakeNames = ["Carlos", "María", "José", "Ana", "Luis", "Elena", "Pedro", "Sofía", "Juan", "Laura"];
const fakeLocations = ["Panamá", "Chiriquí", "Colón", "Panamá Oeste", "Coclé", "Herrera"];

function showSocialProof() {
  const popup = document.getElementById('socialProofPopup');
  if (!popup) return;

  // Seleccionar producto aleatorio
  const items = allProducts.length ? allProducts : STATIC_PRODUCTS;
  if (!items.length) return;
  const randomProd = items[Math.floor(Math.random() * items.length)];
  
  // Nombres y lugares aleatorios
  const name = fakeNames[Math.floor(Math.random() * fakeNames.length)];
  const loc = fakeLocations[Math.floor(Math.random() * fakeLocations.length)];
  const times = ["Hace 2 min", "Hace 5 min", "Hace 12 min", "Justo ahora"];
  const time = times[Math.floor(Math.random() * times.length)];

  document.getElementById('spName').textContent = `${name} de ${loc}`;
  document.getElementById('spProduct').textContent = randomProd.name;
  document.getElementById('spTime').textContent = time;

  popup.classList.add('show');
  
  setTimeout(() => {
    popup.classList.remove('show');
  }, 5000); // mostrar por 5 segundos
}

function initSocialProof() {
  // Iniciar la primera notificación después de 10 segundos
  setTimeout(() => {
    showSocialProof();
    // Luego repetirla aleatoriamente entre 15 y 30 segundos
    setInterval(() => {
      showSocialProof();
    }, Math.floor(Math.random() * 15000) + 15000);
  }, 10000);
}

// Inicializar cuando se cargue el DOM (agregarlo a la función init principal)
document.addEventListener('DOMContentLoaded', () => {
  initScrollAnimations();
  initSocialProof();
});

/* ===================== CARGA DE PÁGINAS DE CATEGORÍA Y MARCAS ===================== */
async function initCategoryPages() {
  const catGrid = document.getElementById('categoryProductsGrid');
  const brandGrid = document.getElementById('brandProductsGrid');

  if (catGrid) {
    catGrid.innerHTML = '<div class="loading-spinner" style="grid-column:1/-1;text-align:center;padding:40px;color:var(--muted);"><i class="fas fa-spinner fa-spin"></i> Cargando productos...</div>';
    const path = window.location.pathname.toLowerCase();
    let cat = '';
    if (path.includes('hombre')) cat = 'Hombre';
    else if (path.includes('mujer')) cat = 'Mujer';
    else if (path.includes('zapatilla')) cat = 'Zapatillas';
    else if (path.includes('accesorio')) cat = 'Accesorios';
    else if (path.includes('oferta')) cat = 'ofertas';

    try {
      let raw = [];
      if (cat === 'ofertas') {
        raw = await fetchProducts({ ofertas: 1 });
      } else if (cat) {
        raw = await fetchProducts({ categoria: cat });
      } else {
        raw = await fetchProducts();
      }
      const items = raw.map(normalize);
      renderGrid('categoryProductsGrid', items);
    } catch (e) {
      console.error(e);
      catGrid.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:#888;padding:40px 0;">Error al cargar los productos.</p>';
    }
  }

  if (brandGrid) {
    brandGrid.innerHTML = '<div class="loading-spinner" style="grid-column:1/-1;text-align:center;padding:40px;color:var(--muted);"><i class="fas fa-spinner fa-spin"></i> Cargando colección...</div>';
    const params = new URLSearchParams(window.location.search);
    const brand = params.get('marca') || params.get('brand') || '';
    
    try {
      let raw = [];
      if (brand) {
        const brandTitle = document.getElementById('brandTitle');
        if (brandTitle) brandTitle.innerHTML = `Colección <span class="text-pink">${brand}</span>`;
        raw = await fetchProducts({ marca: brand });
      } else {
        raw = await fetchProducts();
      }
      const items = raw.map(normalize);
      renderGrid('brandProductsGrid', items);
    } catch (e) {
      console.error(e);
      brandGrid.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:#888;padding:40px 0;">Error al cargar la colección.</p>';
    }
  }
}


/* ===================== ECOSISTEMA DIGITAL, STORYTELLING, FLYERS Y AFILIADOS ===================== */
function scrollToHomeSection(sectionId) {
  const home = document.getElementById('section-home');
  const catalog = document.getElementById('section-catalog');
  if (home && catalog) {
    home.style.display = 'block';
    catalog.style.display = 'none';
  }
  const el = document.getElementById(sectionId);
  if (el) {
    el.classList.add('visible');
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

function handleNewsletterSubmit(e) {
  e.preventDefault();
  const input = document.getElementById('newsletterEmail');
  const resBox = document.getElementById('newsletterResult');
  const email = input ? input.value.trim() : '';
  if (!email) return;

  safeStorage.set('nicky_vip_email', email);
  resBox.style.display = 'block';
  resBox.innerHTML = `✅ <strong>¡Bienvenido/a al Club VIP, ${email.replace(/</g, '&lt;')}!</strong> Tu cupón de bienvenida es <strong style="color:#ff2d78;">BIENVENIDO25</strong> (25% OFF). <button type="button" class="btn-primary btn-sm" style="margin-left:8px;" onclick="copyToClipboard('BIENVENIDO25', this)">Copiar Cupón</button>`;
  input.value = '';
}

function handleAffiliateSubmit(e) {
  e.preventDefault();
  const name = document.getElementById('affName').value.trim();
  const social = document.getElementById('affSocial').value.trim();
  const phone = document.getElementById('affPhone').value.trim();
  const box = document.getElementById('affiliateResult');
  if (!name || !social || !phone) return;

  const clean = name.toUpperCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Z0-9]/g, '').slice(0, 6) || 'NICKY';
  const code = `CREW-${clean}10`;
  safeStorage.set('nicky_affiliate_code', code);

  box.style.display = 'block';
  box.innerHTML = `🎉 <strong>¡Listo, ${name.replace(/</g, '&lt;')}!</strong> Tu código de embajador es <strong style="color:#ff2d78;">${code}</strong>.<br>Comparte este enlace en <strong>${social.replace(/</g, '&lt;')}</strong> y gana 10% por Yappy (${phone.replace(/</g, '&lt;')}). <button type="button" class="btn-secondary btn-sm" style="margin-top:8px;" onclick="copyToClipboard('${code}', this)">Copiar Mi Código</button>`;
}

const FLYERS_DATA = {
  drop: {
    tag: 'FLYER OFICIAL · GRAN DROP URBANO',
    title: 'HASTA 40% OFF EN STREETWEAR',
    desc: 'Válido en Hoodies, Zapatillas Nike, Adidas, Jordan y Accesorios seleccionados. ¡No sigas tendencias, créalas!',
    code: 'NICKY40',
    extra: '📍 Las Cumbres, Panamá Norte · IG @elclosetdenicki · WA +507 6000-0000'
  },
  stand: {
    tag: 'VOLANTE STAND POP-UP · PANAMÁ NORTE',
    title: 'RETIRO GRATIS EN METRO LAS CUMBRES',
    desc: 'Visítanos en nuestro Stand Pop-Up, prueba tu talla, gira la ruleta de premios y llévate tu outfit con envío gratis desde $50.',
    code: 'ENVIOGRATIS',
    extra: '⏰ Lun–Vie 9am–7pm · Sáb 9am–5pm · Pagos por Yappy, Tarjeta y Efectivo'
  },
  crew: {
    tag: 'FLYER COMUNIDAD · EL CLÓSET CREW',
    title: '20% OFF EN TU PRIMERA COMPRA',
    desc: 'Únete a la comunidad urbana más auténtica de Panamá. Acumula puntos Nicky Rewards y participa en sorteos cada mes.',
    code: 'NICKY20',
    extra: '🤝 ¿Quieres ganar 10% por recomendar? Únete al Programa de Afiliados en la web.'
  }
};

function openFlyerModal(type) {
  const data = FLYERS_DATA[type] || FLYERS_DATA.drop;
  const content = document.getElementById('flyerModalContent');
  if (!content) return;
  content.innerHTML = `
    <div class="flyer-poster">
      <span class="flyer-tag">${data.tag}</span>
      <h3>${data.title}</h3>
      <p>${data.desc}</p>
      <div class="flyer-poster-code">${data.code}</div>
      <p style="font-size:0.8rem;color:#aaa;margin-bottom:1.25rem;">${data.extra}</p>
      <div style="display:flex;gap:0.6rem;justify-content:center;flex-wrap:wrap;">
        <button class="btn-primary btn-sm" onclick="copyToClipboard('${data.code}', this)">📋 Copiar Código</button>
        <button class="btn-secondary btn-sm" onclick="window.print()">🖨️ Imprimir Volante</button>
      </div>
    </div>
  `;
  document.getElementById('flyerBackdrop').classList.add('open');
  document.getElementById('flyerOverlay').classList.add('open');
}

function closeFlyerModal() {
  document.getElementById('flyerBackdrop')?.classList.remove('open');
  document.getElementById('flyerOverlay')?.classList.remove('open');
}

function openNickyBotTopic(topic) {
  const btn = document.getElementById('nickyChatBtn');
  const win = document.getElementById('nickyChatWindow');
  const input = document.getElementById('chatInput');
  const sendBtn = document.getElementById('chatSendBtn');
  if (win && !win.classList.contains('open') && btn) {
    btn.click();
  }
  if (topic && input && sendBtn) {
    setTimeout(() => {
      input.value = topic;
      sendBtn.click();
    }, 350);
  }
}


function playStorytellingVideo() {
  const video = document.getElementById('storytellingVideo');
  if (!video) return;
  video.scrollIntoView({ behavior: 'smooth', block: 'center' });
  video.play().catch(() => {});
}
