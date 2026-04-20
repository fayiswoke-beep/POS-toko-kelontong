// script.js - Frontend POS

let cart = [];
let activeTab = 'display';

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
        </div>
    `).join('');
}

function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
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
        cart.push({ id, name, price, qty: 1, stock });
    }
    renderCart();
}

function renderCart() {
    const cartContainer = document.getElementById('cartItems');
    const totalSpan = document.getElementById('totalAmount');
    
    if (cart.length === 0) {
        cartContainer.innerHTML = '<p style="text-align:center; color:gray;">Keranjang kosong</p>';
        totalSpan.innerText = 'Rp 0';
        document.getElementById('changeInfo').innerHTML = '';
        return;
    }
    
    let total = 0;
    cartContainer.innerHTML = cart.map((item, idx) => {
        const subtotal = item.price * item.qty;
        total += subtotal;
        return `
            <div class="cart-item">
                <div class="cart-item-info">
                    <strong>${item.name}</strong><br>
                    @${formatNumber(item.price)}
                </div>
                <div class="cart-item-qty">
                    <button class="qty-btn" onclick="changeQty(${idx}, -1)">-</button>
                    <span>${item.qty}</span>
                    <button class="qty-btn" onclick="changeQty(${idx}, 1)">+</button>
                    <button class="remove-item" onclick="removeItem(${idx})">✖</button>
                </div>
                <div>${formatNumber(subtotal)}</div>
            </div>
        `;
    }).join('');
    
    totalSpan.innerText = `Rp ${formatNumber(total)}`;
    hitungKembalian();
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
    
    let total = parseInt(totalSpan.innerText.replace(/[^0-9]/g, '')) || 0;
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
    
    let total = 0;
    cart.forEach(item => total += item.price * item.qty);
    let bayar = parseInt(document.getElementById('payInput').value) || 0;
    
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
            bayar: bayar
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`Transaksi berhasil!\nTotal: Rp ${formatNumber(total)}\nKembali: Rp ${formatNumber(bayar - total)}`);
            cart = [];
            renderCart();
            document.getElementById('payInput').value = 0;
            loadProducts(); // Refresh stok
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
});