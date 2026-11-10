// Rows of items for purchases and transfers: item, qty, unit (only units of the item's family), price.

export default function lines(items, units, initial = [], withPrice = false) {
    let key = 0;
    const rp = new Intl.NumberFormat('id-ID');
    return {
        items, units, withPrice,
        rows: initial.length ? initial.map(r => ({ key: key++, ...r })) : [{ key: key++, product_id: '', qty: '', unit_id: '', price: '' }],
        add() { this.rows.push({ key: key++, product_id: '', qty: '', unit_id: '', price: '' }); },
        remove(i) { this.rows.splice(i, 1); if (!this.rows.length) this.add(); },
        item(row) { return this.items.find(x => x.id === Number(row.product_id)); },
        unitsFor(row) { const it = this.item(row); return it ? this.units.filter(u => u.family === it.family) : []; },
        picked(row) { const it = this.item(row); if (it) { row.unit_id = it.unit; if (this.withPrice && !row.price && it.cost) row.price = it.cost; } },
        lineTotal(row) { return (Number(row.qty) || 0) * (Number(row.price) || 0); },
        get total() { return this.rows.reduce((s, r) => s + this.lineTotal(r), 0); },
        money(v) { return 'Rp' + rp.format(Math.round(v || 0)); },
    };
}
