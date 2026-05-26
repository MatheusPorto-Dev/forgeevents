// ============================================================
// ForgeEvents - JavaScript principal
// Criado por: Jorge Ferreira
// Aqui coloco toda a interatividade do lado do cliente
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // fecho os alertas automaticamente depois de 4 segundos
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });

    // validacao do formulario de registo
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            const password = document.getElementById('password').value;
            const confirm  = document.getElementById('confirm_password').value;

            if (password !== confirm) {
                e.preventDefault();
                showError('registerForm', 'As passwords não coincidem!');
                return;
            }

            if (password.length < 6) {
                e.preventDefault();
                showError('registerForm', 'A password tem de ter pelo menos 6 caracteres.');
                return;
            }
        });
    }

    // validacao do formulario de login
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            const email    = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;

            if (!email || !password) {
                e.preventDefault();
                showError('loginForm', 'Preenche todos os campos!');
            }
        });
    }

    // validacao do formulario de criacao/edicao de eventos
    const eventForm = document.getElementById('eventForm');
    if (eventForm) {
        eventForm.addEventListener('submit', function (e) {
            const title    = document.getElementById('title').value.trim();
            const date     = document.getElementById('event_date').value;
            const price    = parseFloat(document.getElementById('price').value);
            const capacity = parseInt(document.getElementById('capacity').value);

            if (!title) {
                e.preventDefault();
                showError('eventForm', 'O título do evento é obrigatório!');
                return;
            }

            if (!date) {
                e.preventDefault();
                showError('eventForm', 'A data do evento é obrigatória!');
                return;
            }

            if (isNaN(price) || price < 0) {
                e.preventDefault();
                showError('eventForm', 'O preço tem de ser um número positivo!');
                return;
            }

            if (isNaN(capacity) || capacity < 1) {
                e.preventDefault();
                showError('eventForm', 'A capacidade tem de ser pelo menos 1!');
                return;
            }
        });
    }

    // confirmacao antes de apagar qualquer coisa
    const deleteButtons = document.querySelectorAll('.btn-delete-confirm');
    deleteButtons.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm('Tens a certeza que queres apagar? Esta ação não pode ser desfeita.')) {
                e.preventDefault();
            }
        });
    });

    // atualizo o total do carrinho quando mudo a quantidade
    const quantityInputs = document.querySelectorAll('.qty-input');
    quantityInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            updateCartTotal();
        });
    });

    // pesquisa em tempo real na lista de eventos (filtra os cards visiveis)
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase();
            const cards = document.querySelectorAll('.event-card-wrapper');
            let found = 0;

            cards.forEach(function (card) {
                const title    = card.getAttribute('data-title') || '';
                const category = card.getAttribute('data-category') || '';
                const location = card.getAttribute('data-location') || '';

                if (title.includes(query) || category.includes(query) || location.includes(query)) {
                    card.style.display = '';
                    found++;
                } else {
                    card.style.display = 'none';
                }
            });

            // mostro mensagem se nao houver resultados
            const noResults = document.getElementById('noResults');
            if (noResults) {
                noResults.style.display = found === 0 ? 'block' : 'none';
            }
        });
    }

    // filtro por categoria
    const categoryBtns = document.querySelectorAll('.category-filter');
    categoryBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            categoryBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            const category = this.getAttribute('data-category');
            const cards    = document.querySelectorAll('.event-card-wrapper');

            cards.forEach(function (card) {
                if (category === 'todos' || card.getAttribute('data-category') === category) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });

    // preview da imagem antes de fazer upload
    const imageInput = document.getElementById('image');
    if (imageInput) {
        imageInput.addEventListener('change', function () {
            const preview = document.getElementById('imagePreview');
            if (preview && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
});

// mostro uma mensagem de erro no topo do formulario
function showError(formId, message) {
    const form = document.getElementById(formId);
    // se ja existe um alerta, removo primeiro
    const existing = form.querySelector('.alert-js');
    if (existing) existing.remove();

    const div = document.createElement('div');
    div.className = 'alert alert-danger alert-js';
    div.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>' + message;
    form.insertBefore(div, form.firstChild);

    // auto-remove depois de 4 segundos
    setTimeout(() => div.remove(), 4000);
}

// calculo o total do carrinho no lado do cliente
function updateCartTotal() {
    let total = 0;
    document.querySelectorAll('.cart-row').forEach(function (row) {
        const price = parseFloat(row.getAttribute('data-price') || 0);
        const qty   = parseInt(row.querySelector('.qty-input')?.value || 1);
        const sub   = price * qty;
        total += sub;

        const subEl = row.querySelector('.subtotal');
        if (subEl) subEl.textContent = sub.toFixed(2).replace('.', ',') + ' €';
    });

    const totalEl = document.getElementById('cartTotal');
    if (totalEl) totalEl.textContent = total.toFixed(2).replace('.', ',') + ' €';
}
