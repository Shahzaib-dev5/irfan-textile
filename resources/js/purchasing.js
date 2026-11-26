// Read-only guidance; stock, matching and money validation remain on the server.
export function purchasingDocument(config) {
    return {
        lines: [], nextId: 1, kind: config.kind, items: config.items || [],
        quickOpen: false, quickBusy: false, quickErrors: {}, quickTarget: null,
        quick: { sku: '', name: '', item_type: 'grey_fabric', category_id: '', base_unit_id: '', track_rolls: false, composition: '', weave: '', width_mm: '', gsm: '' },
        orderInfo: config.orderInfo, receiptInfo: config.receiptInfo, positionInfo: config.positionInfo,
        init() { this.lines = config.lines.map((line) => this.makeLine(line)); },
        makeLine(line = {}) { return { quality_status: 'pending', discount_amount: '0', rejected_quantity: '0', ...config.defaults, ...line, rowId: this.nextId++ }; },
        add() { this.lines.push(this.makeLine()); },
        remove(index) { this.lines.splice(index, 1); },
        openQuick(line) {
            this.quickTarget = line; this.quickErrors = {};
            this.quick = { sku: '', name: '', item_type: 'grey_fabric', category_id: '', base_unit_id: '', track_rolls: false, composition: '', weave: '', width_mm: '', gsm: '' };
            this.quickOpen = true;
        },
        async saveQuick() {
            this.quickBusy = true; this.quickErrors = {};
            try {
                const response = await fetch(config.quickUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ sku: this.quick.sku, name: this.quick.name, item_type: this.quick.item_type, category_id: this.quick.category_id, base_unit_id: this.quick.base_unit_id, track_rolls: this.quick.track_rolls, fabric: { composition: this.quick.composition || null, weave: this.quick.weave || null, width_mm: this.quick.width_mm || null, gsm: this.quick.gsm || null } }),
                });
                const data = await response.json();
                if (!response.ok) { this.quickErrors = data.errors || { item: [data.message || 'The textile item could not be created.'] }; return; }
                this.items.push(data.item);
                if (this.quickTarget) { this.quickTarget.item_id = String(data.item.id); this.quickTarget.unit_id = String(data.item.base_unit_id); }
                this.quickOpen = false;
            } finally { this.quickBusy = false; }
        },
        order(line) { return this.orderInfo[line.purchase_order_line_id] || {}; },
        receipt(line) { return this.receiptInfo[line.goods_receipt_line_id] || {}; },
        positionsFor(line) {
            const source = this.receipt(line);
            return this.positionInfo.filter((p) => p.lot === source.lot && p.roll === source.roll && (!p.tracked || Number(p.onHand) <= Number(source.returnable)));
        },
        position(line) { return this.positionsFor(line).find((p) => String(p.id) === String(line.stock_position_id)) || {}; },
        selectReceipt(line) {
            if (this.kind === 'bill') line.unit_price = this.receipt(line).cost || '';
            if (this.kind === 'return') { const positions = this.positionsFor(line); line.stock_position_id = positions.length === 1 ? positions[0].id : ''; }
        },
        billDifference(line) {
            const quantity = Number(line.quantity || 0);
            return (quantity * (Number(line.unit_price || 0) - Number(this.receipt(line).cost || 0)) - Number(line.discount_amount || 0)).toLocaleString('en-PK', { maximumFractionDigits: 4 });
        },
        returnLimit(line) { return Math.max(0, Math.min(Number(this.position(line).available || 0), Number(this.receipt(line).returnable || 0))); },
    };
}
