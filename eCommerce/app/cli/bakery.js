function showSection(sectionId) {
    const sections = ['homeSection','descriptionSection','menuSection','createOrderSection'];
    sections.forEach(s => {
        const el = document.getElementById(s);
        if (!el) return;
        if (s === sectionId) el.classList.remove('hidden');
        else el.classList.add('hidden');
    });
}

document.addEventListener('DOMContentLoaded', function() {
    showSection('homeSection');

    const btnGo = document.getElementById('btnGoOperation');
    if (btnGo) btnGo.addEventListener('click', goSelectedOperation);

    document.querySelectorAll('.prd-check').forEach(chk => {
        chk.addEventListener('change', function() {
            const idx = this.dataset.index;
            const qty = document.querySelector('.prd-qty[data-index="'+idx+'"]');
            if (!qty) return;
            if (this.checked) {
                qty.removeAttribute('disabled');
            } else {
                qty.setAttribute('disabled','');
            }
        });
    });

    const form = document.getElementById('orderForm');
    if (form) form.addEventListener('submit', submitOrder);
});

function goSelectedOperation() {
    const selected = document.querySelector('input[name="operation"]:checked').value;
    if (selected === 'create') {
        showSection('createOrderSection');
    } else if (selected === 'viewAll') {
        window.location.href = '../srv/view_all_orders.php';
    } else if (selected === 'viewOne') {
        const input = document.getElementById('menuViewOrderId');
        const id = input ? input.value.trim() : '';
        const box = document.getElementById('menuResultArea') || document.getElementById('resultArea');
        if (!id){
            if (box){ box.style.color='crimson'; box.textContent='Please type an Order ID.'; }
            return;
        }
        fetchOneOrder(id, 'menuResultArea');
    }
}

function validateFormData(data) {
    const errors = [];
    if (!data.orderId || data.orderId.trim() === '') errors.push('Order ID is required.');
    if (!data.fullName || data.fullName.trim() === '') errors.push('Full name is required.');
    if (!data.address || data.address.trim() === '') errors.push('Address is required.');
    if (!data.email || data.email.trim() === '') errors.push('Email is required.');
    if (!data.phone || data.phone.trim() === '') errors.push('Phone is required.');

    const anyProduct = data.products.some(p => p.selected && p.quantity > 0);
    if (!anyProduct) errors.push('Please select at least one product with quantity.');

    return errors;
}

async function submitOrder(ev) {
    ev.preventDefault();
    const resultArea = document.getElementById('resultArea');
    resultArea.style.color = '#1b4b8f';
    resultArea.textContent = 'Processing...';

    const orderId = document.getElementById('orderId').value.trim();
    const fullName = document.getElementById('fullName').value.trim();
    const address = document.getElementById('address').value.trim();
    const email = document.getElementById('email').value.trim();
    const phone = document.getElementById('phone').value.trim();

    const products = [];
    document.querySelectorAll('.product-row').forEach((row, i) => {
        const idx = row.querySelector('.prd-check')?.dataset.index;
        const name = row.querySelector('.prd-name')?.textContent || `Product ${i+1}`;
        const price = parseFloat(row.querySelector('.prd-price')?.dataset.price || '0');
        const selected = row.querySelector('.prd-check')?.checked || false;
        const qtyInput = row.querySelector('.prd-qty');
        const quantity = qtyInput ? parseInt(qtyInput.value, 10) || 0 : 0;
        products.push({ index: idx, name, price, selected, quantity });
    });

    const payload = {
        orderId, fullName, address, email, phone,
        products
    };

    const errors = validateFormData(payload);
    if (errors.length) {
        resultArea.style.color = 'crimson';
        resultArea.textContent = 'Errors: ' + errors.join(' | ');
        return;
    }

    try {
        const resp = await fetch('../srv/create_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        if (!resp.ok) {
            const txt = await resp.text();
            resultArea.style.color = 'crimson';
            resultArea.textContent = 'Server error: ' + txt;
            return;
        }

        const json = await resp.json();

        if (json.success) {
            resultArea.style.color = '#1b4b8f';
            resultArea.textContent = `Order saved (ID: ${json.orderId}). Total with VAT (21%): €${json.total_with_vat}`;
        } else {
            resultArea.style.color = 'crimson';
            resultArea.textContent = 'Error: ' + (json.message || 'Unknown');
        }
    } catch (err) {
        resultArea.style.color = 'crimson';
        resultArea.textContent = 'Network error: ' + err.message;
    }
}

async function fetchOneOrder(orderId, targetId) {
    const resultArea = document.getElementById('resultArea');
    resultArea.style.color = '#1b4b8f';
    resultArea.textContent = 'Fetching order...';

    try {
        const resp = await fetch(`../srv/view_one_order.php?id=${encodeURIComponent(orderId)}`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });

        if (!resp.ok) {
            const txt = await resp.text();
            resultArea.style.color = 'crimson';
            resultArea.textContent = 'Server error: ' + txt;
            return;
        }

        const json = await resp.json();
        if (json.success) {
            const o = json.order;
            let html = `Order ID: ${o.orderId}\nCustomer: ${o.fullName}\nAddress: ${o.address}\nEmail: ${o.email}\nPhone: ${o.phone}\n\nProducts:\n`;
            o.products.forEach(p => {
                html += ` - ${p.name} x${p.quantity} @ €${p.price} => €${p.line}\n`;
            });
            html += `\nSubtotal: €${o.subtotal}\nVAT rate: ${o.vat_rate*100}%\nTotal with VAT: €${o.total_with_vat}`;
            resultArea.style.whiteSpace = 'pre-wrap';
            resultArea.style.color = '#1b4b8f';
            resultArea.textContent = html;
        } else {
            resultArea.style.color = 'crimson';
            resultArea.textContent = 'Error: ' + (json.message || 'Order not found');
        }
    } catch (err) {
        resultArea.style.color = 'crimson';
        resultArea.textContent = 'Network error: ' + err.message;
    }
}

document.addEventListener('DOMContentLoaded', function(){
  function getSelectedOp(){
    const el = document.querySelector('input[name="operation"]:checked');
    return el ? el.value : null;
  }
  function toggleViewOne(){
    var row = document.getElementById('viewOneInputRow');
    if (!row) return;
    if (getSelectedOp()==='viewOne'){ row.style.display='flex'; row.setAttribute('aria-hidden','false'); }
    else { row.style.display='none'; row.setAttribute('aria-hidden','true'); }
  }
  document.querySelectorAll('input[name="operation"]').forEach(function(r){ r.addEventListener('change', toggleViewOne); });
  toggleViewOne();
});