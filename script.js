// script.js - Frontend POS dengan Diskon

let cart = [];
let activeTab = 'display';
let diskonValue = 0;
let diskonTipe = 'nominal';

// Load produk dari database via AJAX
function loadProducts() {
    fetch(`proses.php?action=get_products&kategori=${activeTab}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderProducts(data.data);
            }
        });
}

function renderProducts(products) {
    const grid = document.getElementById('productGrid');
    if (!grid) return;
    
    if (products.length === 0) {
        grid.innerHTML = '<p style="text-align:center;">Tidak ada produk</p>';
        return;
    }
    
    grid.innerHTML = products.map(prod => `
        <div class="product-card" onclick="addToCart(${prod.id}, '${prod.nama_barang}', ${prod.harga_jual}, ${prod.stok})">
            <div class="product-name">${prod.nama_barang}</div>
            <div class="product-price">Rp ${formatNumber(prod.harga_jual)}</div>
            <div class="product-stock">Stok: ${prod.stok}</div>
            ${prod.stok <= prod.minimal_stok ? '<div class="stock-warning">⚠️ Stok Menipis!</div>' : ''}
        </div>
    `).join('');
}

function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function parseRupiah(str) {
    return parseInt(str.replace(/[^0-9]/g, '')) || 0;
}

function addToCart(id, name, price, stock) {
    const existing = cart.find(item => item.id === id);
    if (existing) {
        if (existing.qty + 1 > stock) {
            alert(`Stok ${name} hanya tersisa ${stock}`);
            return;
        }
        existing.qty++;
    } else {
        cart.push({ id, name, price, qty: 1, stock, diskonItem: 0 });
    }
    renderCart();
}

function renderCart() {
    const cartContainer = document.getElementById('cartItems');
    const subtotalSpan = document.getElementById('subtotalAmount');
    
    if (cart.length === 0) {
        cartContainer.innerHTML = '<p style="text-align:center; color:gray;">Keranjang kosong</p>';
        subtotalSpan.innerText = 'Rp 0';
        hitungTotalDanDiskon();
        return;
    }
    
    let subtotal = 0;
    cartContainer.innerHTML = cart.map((item, idx) => {
        const subtotalItem = item.price * item.qty;
        subtotal += subtotalItem;
        return `
            <div class="cart-item">
                <div class="cart-item-info">
                    <strong>${item.name}</strong><br>
                    @${formatNumber(item.price)}
                    ${item.diskonItem > 0 ? `<span style="color:green; font-size:0.7rem;"> Diskon item: ${item.diskonItem}%</span>` : ''}
                </div>
                <div class="cart-item-qty">
                    <button class="qty-btn" onclick="changeQty(${idx}, -1)">-</button>
                    <span>${item.qty}</span>
                    <button class="qty-btn" onclick="changeQty(${idx}, 1)">+</button>
                    <input type="number" class="item-diskon" data-idx="${idx}" placeholder="diskon %" value="${item.diskonItem}" style="width:60px;">
                    <button class="remove-item" onclick="removeItem(${idx})">✖</button>
                </div>
                <div>${formatNumber(subtotalItem)}</div>
            </div>
        `;
    }).join('');
    
    subtotalSpan.innerText = `Rp ${formatNumber(subtotal)}`;
    
    // Event listener untuk diskon per item
    document.querySelectorAll('.item-diskon').forEach(input => {
        input.addEventListener('change', function() {
            const idx = parseInt(this.dataset.idx);
            const diskonPersen = parseInt(this.value) || 0;
            cart[idx].diskonItem = Math.min(100, Math.max(0, diskonPersen));
            renderCart();
        });
    });
    
    hitungTotalDanDiskon();
}

function hitungTotalDanDiskon() {
    let subtotal = 0;
    cart.forEach(item => {
        subtotal += item.price * item.qty;
    });
    
    // Hitung diskon dari item
    let totalDiskonItem = 0;
    cart.forEach(item => {
        if (item.diskonItem > 0) {
            totalDiskonItem += (item.price * item.qty * item.diskonItem / 100);
        }
    });
    
    // Hitung diskon global
    let diskonGlobal = 0;
    if (diskonTipe === 'nominal') {
        diskonGlobal = Math.min(diskonValue, subtotal - totalDiskonItem);
    } else {
        diskonGlobal = (subtotal - totalDiskonItem) * diskonValue / 100;
    }
    
    const totalDiskon = totalDiskonItem + diskonGlobal;
    const totalAkhir = subtotal - totalDiskon;
    
    document.getElementById('diskonAmount').innerHTML = `Rp ${formatNumber(totalDiskon)}`;
    document.getElementById('totalAmount').innerHTML = `Rp ${formatNumber(totalAkhir)}`;
    
    return { subtotal, totalDiskon, totalAkhir };
}

function changeQty(index, delta) {
    const item = cart[index];
    const newQty = item.qty + delta;
    
    if (newQty < 1) {
        cart.splice(index, 1);
    } else if (newQty > item.stock) {
        alert(`Stok ${item.name} hanya tersisa ${item.stock}`);
        return;
    } else {
        item.qty = newQty;
    }
    renderCart();
}

function removeItem(index) {
    cart.splice(index, 1);
    renderCart();
}

function hitungKembalian() {
    const totalSpan = document.getElementById('totalAmount');
    const payInput = document.getElementById('payInput');
    const changeSpan = document.getElementById('changeInfo');
    
    let total = parseRupiah(totalSpan.innerText);
    let bayar = parseInt(payInput.value) || 0;
    
    if (bayar >= total && total > 0) {
        changeSpan.innerHTML = `✅ Kembalian: Rp ${formatNumber(bayar - total)}`;
    } else if (bayar < total && total > 0) {
        changeSpan.innerHTML = `⚠️ Kurang: Rp ${formatNumber(total - bayar)}`;
    } else {
        changeSpan.innerHTML = '';
    }
}

function checkout() {
    if (cart.length === 0) {
        alert('Keranjang kosong!');
        return;
    }
    
    let total = parseRupiah(document.getElementById('totalAmount').innerText);
    let bayar = parseInt(document.getElementById('payInput').value) || 0;
    let diskonTotal = parseRupiah(document.getElementById('diskonAmount').innerText);
    
    if (bayar < total) {
        alert('Uang tidak cukup!');
        return;
    }
    
    // Kirim data ke server
    fetch('proses.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            action: 'checkout',
            cart: JSON.stringify(cart),
            total: total,
            bayar: bayar,
            diskon: diskonTotal
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Redirect ke halaman cetak struk
            window.open(`cetak_struk.php?invoice=${data.no_invoice}`, '_blank');
            alert(`Transaksi berhasil!\nNo. Invoice: ${data.no_invoice}\nTotal: Rp ${formatNumber(total)}\nKembali: Rp ${formatNumber(bayar - total)}`);
            cart = [];
            renderCart();
            document.getElementById('payInput').value = 0;
            document.getElementById('diskonValue').value = 0;
            loadProducts();
        } else {
            alert('Gagal: ' + data.message);
        }
    });
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    loadProducts();
    
    // Tab switching
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            activeTab = this.dataset.tab;
            loadProducts();
        });
    });
    
    document.getElementById('clearCartBtn')?.addEventListener('click', () => {
        if (confirm('Kosongkan keranjang?')) {
            cart = [];
            renderCart();
        }
    });
    
    document.getElementById('payInput')?.addEventListener('input', hitungKembalian);
    document.getElementById('checkoutBtn')?.addEventListener('click', checkout);
    
    // Diskon global
    document.getElementById('applyDiskonBtn')?.addEventListener('click', () => {
        diskonValue = parseInt(document.getElementById('diskonValue').value) || 0;
        diskonTipe = document.getElementById('diskonTipe').value;
        renderCart();
    });
});