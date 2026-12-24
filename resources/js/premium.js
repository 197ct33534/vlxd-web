const find = selector => document.querySelector(selector);
const all = selector => [...document.querySelectorAll(selector)];
const money = value => value.toLocaleString('vi-VN') + ' đ';
const normalize = value => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replaceAll('đ', 'd').trim();

function initEstimate() {
    const search = find('.search input');
    const groups = all('[data-group]');
    const rows = all('[data-price]');
    const list = find('#selected');
    const message = find('.quote-form textarea');
    const share = find('#share');
    const mobile = find('#mobile-total');
    const copy = find('#copy-list');
    let filter = '';
    let summary = '';
    let inserted = '';

    function updateFilter() {
        const words = normalize(search.value).split(/\s+/);
        let visible = 0;
        for (const group of groups) {
            let matches = 0;
            for (const row of group.querySelectorAll('[data-price]')) {
                const label = normalize(row.querySelector('input').getAttribute('aria-label'));
                row.hidden = !words.every(word => label.includes(word));
                if (!row.hidden) matches++;
            }
            group.hidden = !matches || (filter && filter !== group.dataset.group);
            if (!group.hidden) visible++;
        }
        find('#empty-result').hidden = visible > 0;
        for (const button of all('.filters button')) {
            button.setAttribute('aria-pressed', button.dataset.filter === filter);
        }
    }

    search.addEventListener('input', updateFilter);
    for (const link of all('[data-filter]')) {
        link.addEventListener('click', () => {
            filter = link.dataset.filter;
            search.value = '';
            updateFilter();
        });
    }

    function render() {
        const lines = [];
        let total = 0;
        list.replaceChildren();
        for (const row of rows) {
            const input = row.querySelector('input');
            const quantity = input.valueAsNumber || 0;
            row.classList.toggle('chosen', quantity > 0);
            if (!quantity) continue;
            const amount = quantity * Number(row.dataset.price);
            total += amount;
            const label = input.getAttribute('aria-label') + ' × ' + quantity;
            lines.push(label + ': ' + money(amount));
            const item = document.createElement('li');
            const name = document.createElement('span');
            name.textContent = label;
            const sum = document.createElement('b');
            sum.textContent = money(amount);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.setAttribute('aria-label', 'Xóa ' + label);
            remove.addEventListener('click', () => change(input, 0));
            item.append(name, sum, remove);
            list.append(item);
        }
        summary = lines.length ? ['Vật liệu cần báo giá:', ...lines, 'Tạm tính chưa gồm vận chuyển: ' + money(total)].join('\n') : '';
        find('#guide').hidden = !!summary;
        find('.subtotal output').textContent = money(total);
        copy.hidden = !summary;
        share.hidden = true;
        mobile.href = summary ? '#du-toan' : '#bao-gia';
        mobile.querySelector('span').textContent = summary ? money(total) : 'Tính chi phí';
        if (inserted && message.value.startsWith(inserted)) fillRequest();
    }

    function change(input, value) {
        input.value = Math.min(Number(input.max), Math.max(0, Math.trunc(value))) || '';
        render();
    }

    for (const row of rows) {
        const input = row.querySelector('input');
        for (const button of row.querySelectorAll('button')) {
            button.addEventListener('click', () => change(input, Number(input.value) + Number(button.dataset.change)));
        }
        input.addEventListener('input', () => {
            if (!input.validity.valid) change(input, input.valueAsNumber || 0);
            else render();
        });
    }

    function fillRequest() {
        const notes = inserted && message.value.startsWith(inserted)
            ? message.value.slice(inserted.length) : message.value;
        const prefix = summary ? summary + '\n' : '';
        if (prefix.length + notes.length > message.maxLength) {
            message.setCustomValidity('Danh sách và ghi chú vượt quá 1.000 ký tự. Hãy rút gọn hoặc sao chép để gửi qua Zalo.');
            return false;
        }
        message.setCustomValidity('');
        inserted = prefix;
        message.value = prefix + notes;
        return true;
    }

    message.addEventListener('input', () => message.setCustomValidity(''));
    find('#use-list').addEventListener('click', () => {
        if (!fillRequest()) message.reportValidity();
    });
    copy.addEventListener('click', async () => {
        const fallback = share.querySelector('textarea');
        share.hidden = false;
        fallback.hidden = true;
        try {
            await navigator.clipboard.writeText(summary);
            share.querySelector('p').textContent = 'Đã sao chép. Mở Zalo, dán danh sách và gửi cho cửa hàng.';
        } catch {
            share.querySelector('p').textContent = 'Hãy sao chép danh sách bên dưới rồi dán vào Zalo.';
            fallback.hidden = false;
            fallback.value = summary;
            fallback.select();
        }
    });
    for (const el of all('[data-interactive]')) el.hidden = false;
    updateFilter();
    render();
}

if (find('#du-toan')) initEstimate();
