let cart = [];

// Наполнение списка тарифов при выборе категории
function populateTitles() {
    const selectedCategory = document.getElementById('service_category').value;
    const serviceSelect = document.getElementById('service_id');
    const titleBlock = document.getElementById('title_block');
    
    serviceSelect.innerHTML = '<option value="" disabled selected>-- Выберите вариант тарифа --</option>';
    
    const filtered = allServices.filter(s => s.category === selectedCategory);
    
    if (filtered.length > 0) {
        filtered.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.setAttribute('data-price', s.price);
            opt.setAttribute('data-title', s.title);
            opt.setAttribute('data-category', s.category);
            opt.textContent = `${s.title} (${parseFloat(s.price).toLocaleString('ru-RU')} ₽)`;
            serviceSelect.appendChild(opt);
        });
        titleBlock.style.display = 'block';
    } else {
        titleBlock.style.display = 'none';
    }
}

// Добавление в корзину
function addToCart() {
    const serviceSelect = document.getElementById('service_id');
    const quantityInput = document.getElementById('quantity');
    
    if (serviceSelect.selectedIndex <= 0) {
        alert('Пожалуйста, выберите услугу!');
        return;
    }
    
    const quantity = Number(quantityInput.value);
    if (!Number.isSafeInteger(quantity) || quantity < 1) {
        alert('Количество должно быть целым числом не меньше 1.');
        return;
    }

    const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
    const item = {
        id: selectedOption.value,
        title: selectedOption.getAttribute('data-title'),
        category: selectedOption.getAttribute('data-category'),
        price: parseFloat(selectedOption.getAttribute('data-price')),
        quantity: quantity
    };
    
    const existingIndex = cart.findIndex(i => i.id === item.id);
    if (existingIndex > -1) {
        if (!Number.isSafeInteger(cart[existingIndex].quantity + item.quantity)) {
            alert('Слишком большое количество для одной услуги.');
            return;
        }
        cart[existingIndex].quantity += item.quantity;
    } else {
        cart.push(item);
    }
    
    quantityInput.value = 1;
    renderCart();
}

// Удаление из корзины
function removeFromCart(index) {
    cart.splice(index, 1);
    renderCart();
}

// Отрисовка таблицы
function renderCart() {
    const tbody = document.getElementById('cart_tbody');
    const totalSpan = document.getElementById('cart_total');
    
    if (cart.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Список пуст.</td></tr>';
        totalSpan.textContent = '0';
        return;
    }
    
    tbody.innerHTML = '';
    let grandTotal = 0;
    
    cart.forEach((item, index) => {
        const rowSum = item.price * item.quantity;
        grandTotal += rowSum;
        
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td data-label="Услуга"><b>${item.category}</b><br><small>(${item.title})</small></td>
            <td data-label="Количество">${item.quantity} шт.</td>
            <td data-label="Сумма"><b>${rowSum.toLocaleString('ru-RU')} ₽</b></td>
            <td><button type="button" aria-label="Удалить услугу" class="btn-danger" onclick="removeFromCart(${index})">✕</button></td>
        `;
        tbody.appendChild(tr);
    });
    
    totalSpan.textContent = grandTotal.toLocaleString('ru-RU');
}

// Подготовка перед отправкой формы
function prepareFormSubmission() {
    if (cart.length === 0) {
        alert('Корзина пуста!');
        return false;
    }
    document.getElementById('hidden_cart_items').value = JSON.stringify(cart);
    return true;
}