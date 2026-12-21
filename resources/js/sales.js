export function salesForm(initial = [], sources = [], positions = [], itemUrl = '', warehouseId = '', directDispatch = false) {
    return {
        lines: [], sources, positions, itemUrl, warehouseId, results: [], query: '', searchError: '', serial: 0, searchSequence: 0,
        init() { this.lines = (initial.length ? initial : [{}]).map(row => this.normalize(row)); },
        normalize(row) { return {key: ++this.serial, item_id:'', unit_id:'', quantity:'', unit_price:'', discount_amount:'0', sales_order_line_id:'', stock_position_id:'', base_quantity:'', sales_dispatch_line_id:'', warehouse_location_id:'', lot_number:'', condition_code:'quarantine', sales_invoice_dispatch_match_id:'', sales_return_line_id:'', credited_base_quantity:'0', net_amount:'', description:'', ...row}; },
        add() { this.lines.push(this.normalize({})); },
        remove(key) { if(this.lines.length > 1) this.lines = this.lines.filter(row => row.key !== key); },
        async search() {
            const sequence=++this.searchSequence;
            try { const response=await fetch(this.itemUrl+'?q='+encodeURIComponent(this.query),{headers:{Accept:'application/json'}}); if(!response.ok) throw new Error('search'); const rows=await response.json(); if(sequence===this.searchSequence) { this.results=rows; this.searchError=''; } }
            catch { if(sequence===this.searchSequence) this.searchError='Item search is unavailable. Please try again.'; }
        },
        choose(row, item) { if (!item) return; row.item_id=String(item.id); row.unit_id=String(item.unit_id); row.item_label=item.label; row.units=item.units; },
        source(row, field) { return this.sources.find(s => String(s.id)===String(row[field])); },
        positionsFor(row) {
            const source = this.source(row, 'sales_order_line_id');
            const itemId = source?.item_id || row.item_id;
            return this.positions.filter(position => itemId && String(position.item_id) === String(itemId)
                && (!this.warehouseId || String(position.warehouse_id) === String(this.warehouseId))
                && (!directDispatch || Number(position.available) > 0));
        },
        visibleSources() {
            if (!directDispatch || !this.warehouseId) return this.sources;
            const availableItems = new Set(this.positions
                .filter(position => String(position.warehouse_id) === String(this.warehouseId) && Number(position.available) > 0)
                .map(position => String(position.item_id)));
            return this.sources.filter(source => availableItems.has(String(source.item_id)));
        },
        setWarehouse(id) {
            this.warehouseId = id;
            for (const row of this.lines) {
                if (directDispatch && !this.visibleSources().some(source => String(source.id) === String(row.item_id))) row.item_id = '';
                if (row.stock_position_id && !this.positionsFor(row).some(position => String(position.id) === String(row.stock_position_id))) row.stock_position_id = '';
            }
        },
        lineAmount(row) {
            const quantity = Number(directDispatch ? row.base_quantity : row.quantity);
            const amount = quantity * Number(row.unit_price) - Number(row.discount_amount);
            return Number.isFinite(amount) ? Math.max(0, amount) : 0;
        },
        formatAmount(amount) {
            return amount.toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        estimate(row) {
            return this.formatAmount(this.lineAmount(row));
        },
        estimatedTotal() {
            return this.formatAmount(this.lines.reduce((total, row) => total + this.lineAmount(row), 0));
        }
    };
}
