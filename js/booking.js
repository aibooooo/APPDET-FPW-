document.addEventListener('DOMContentLoaded', function () {

    var selectedDate = null;
    var selectedType = null;
    var currentVenue = null;
    var currentPrices = {};
    var selectedSeats = [];
    var maxSelectableSeats = 10;
    var reservedForDate = [];

    var calBtns       = document.querySelectorAll('.cal-date-btn');
    var dayInfo       = document.getElementById('event-day-info');
    var dayTitle      = document.getElementById('day-event-title');
    var dayBattles    = document.getElementById('day-battles');
    var typeBtns      = document.querySelectorAll('.ticket-type-btn');
    var seatDisplay   = document.getElementById('seat-display');
    var seatSectionIn = document.getElementById('seat_section');
    var priceInput    = document.getElementById('seat_price');
    var labelInput    = document.getElementById('seat_label');
    var typeInput     = document.getElementById('ticket_type');
    var eventNameIn   = document.getElementById('h_event_name');
    var eventDateIn   = document.getElementById('h_event_date');
    var bookBtn       = document.getElementById('book-btn');
    var summaryEl     = document.getElementById('booking-summary');
    var sumSeats      = document.getElementById('sum-seats');
    var sumDate       = document.getElementById('sum-date');
    var sumType       = document.getElementById('sum-type');
    var sumQty        = document.getElementById('sum-qty');
    var sumTotal      = document.getElementById('sum-total');
    var form          = document.getElementById('booking-form');
    var qtyInput      = document.getElementById('ticket_qty');
    var seatMap       = document.getElementById('seat-map');
    var seatPrompt    = document.getElementById('seat-map-prompt');
    var zoneLegend    = document.getElementById('zone-legend');
    var capNote       = document.getElementById('capacity-note');
    var stageLabel    = document.querySelector('.seat-stage');

    function formatPrice(n) { return '₱' + Math.round(n).toLocaleString(); }

    function getSeatPrice(zone) {
        var base = currentPrices[zone] || 0;
        if (selectedType === 'PRIORITY') return base + 500;
        return base;
    }

    function updateLegend() {
        var el;
        el = document.getElementById('zpl-vip');
        if (el) el.textContent = 'VIP — ' + formatPrice(currentPrices.VIP || 0);
        el = document.getElementById('zpl-premium');
        if (el) el.textContent = 'PREMIUM — ' + formatPrice(currentPrices.PREMIUM || 0);
        el = document.getElementById('zpl-standard');
        if (el) el.textContent = 'STANDARD — ' + formatPrice(currentPrices.STANDARD || 0);
        el = document.getElementById('zpl-general');
        if (el) el.textContent = 'GENERAL — ' + formatPrice(currentPrices.GENERAL || 0);
    }

    function createSeatBtn(parent, zone, color, seatId) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'seat-btn';
        btn.dataset.id = seatId;
        btn.dataset.zone = zone;
        btn.dataset.color = color;
        btn.textContent = seatId;
        btn.title = seatId + ' — ' + zone + ' — ' + formatPrice(getSeatPrice(zone));

        if (reservedForDate.indexOf(seatId) !== -1) {
            btn.classList.add('reserved');
            btn.disabled = true;
        } else {
            btn.style.backgroundColor = color;
            btn.addEventListener('click', onSeatClick);
        }
        parent.appendChild(btn);
    }

    function buildStageLayout(layout) {
        if (stageLabel) { stageLabel.textContent = 'STAGE'; stageLabel.style.display = ''; }

        layout.rows.forEach(function(sr) {
            var rowEl = document.createElement('div');
            rowEl.className = 'seat-row';

            var lbl = document.createElement('span');
            lbl.className = 'seat-row-label';
            lbl.textContent = sr.row;
            rowEl.appendChild(lbl);

            var wrap = document.createElement('div');
            wrap.className = 'seat-row-seats';

            var seatNum = 0;
            [sr.left, sr.center, sr.right].forEach(function(count) {
                var grp = document.createElement('div');
                grp.className = 'seat-section-group';
                for (var i = 0; i < count; i++) {
                    seatNum++;
                    createSeatBtn(grp, sr.zone, sr.color, sr.row + seatNum);
                }
                wrap.appendChild(grp);
            });

            rowEl.appendChild(wrap);
            seatMap.appendChild(rowEl);
        });
    }

    function buildRingedLayout(layout) {
        if (stageLabel) { stageLabel.style.display = 'none'; }

        var rows = layout.rows;
        var reversed = rows.slice().reverse();

        reversed.forEach(function(sr) {
            var rowEl = document.createElement('div');
            rowEl.className = 'seat-row';
            var lbl = document.createElement('span');
            lbl.className = 'seat-row-label';
            lbl.textContent = sr.row;
            rowEl.appendChild(lbl);

            var wrap = document.createElement('div');
            wrap.className = 'seat-row-seats';
            var grp = document.createElement('div');
            grp.className = 'seat-section-group';
            for (var i = 1; i <= sr.north; i++) {
                createSeatBtn(grp, sr.zone, sr.color, sr.row + i);
            }
            wrap.appendChild(grp);
            rowEl.appendChild(wrap);
            seatMap.appendChild(rowEl);
        });

        var mid = document.createElement('div');
        mid.className = 'ring-middle';

        var wSide = document.createElement('div');
        wSide.className = 'ring-side ring-west';
        reversed.forEach(function(sr) {
            var col = document.createElement('div');
            col.className = 'ring-side-col';
            for (var w = 1; w <= sr.west; w++) {
                var sn = sr.north + sr.east + sr.south + w;
                createSeatBtn(col, sr.zone, sr.color, sr.row + sn);
            }
            wSide.appendChild(col);
        });
        mid.appendChild(wSide);

        var ringEl = document.createElement('div');
        ringEl.className = 'ring-center';
        ringEl.textContent = 'RING';
        mid.appendChild(ringEl);

        var eSide = document.createElement('div');
        eSide.className = 'ring-side ring-east';
        rows.forEach(function(sr) {
            var col = document.createElement('div');
            col.className = 'ring-side-col';
            for (var e = 1; e <= sr.east; e++) {
                var sn = sr.north + e;
                createSeatBtn(col, sr.zone, sr.color, sr.row + sn);
            }
            eSide.appendChild(col);
        });
        mid.appendChild(eSide);

        seatMap.appendChild(mid);

        rows.forEach(function(sr) {
            var rowEl = document.createElement('div');
            rowEl.className = 'seat-row';
            var lbl = document.createElement('span');
            lbl.className = 'seat-row-label';
            lbl.textContent = sr.row;
            rowEl.appendChild(lbl);

            var wrap = document.createElement('div');
            wrap.className = 'seat-row-seats';
            var grp = document.createElement('div');
            grp.className = 'seat-section-group';
            for (var s = 1; s <= sr.south; s++) {
                var sn = sr.north + sr.east + s;
                createSeatBtn(grp, sr.zone, sr.color, sr.row + sn);
            }
            wrap.appendChild(grp);
            rowEl.appendChild(wrap);
            seatMap.appendChild(rowEl);
        });
    }

    function buildSeatMap() {
        if (!selectedDate || !currentVenue) return;
        reservedForDate = RESERVED_MAP[selectedDate] || [];
        selectedSeats = [];

        seatMap.innerHTML = '';
        if (seatPrompt) seatPrompt.style.display = 'none';
        if (zoneLegend) zoneLegend.style.display = 'flex';

        var layout = VENUE_LAYOUTS[currentVenue];
        if (!layout) return;

        updateLegend();

        if (layout.type === 'stage') {
            buildStageLayout(layout);
        } else {
            buildRingedLayout(layout);
        }

        updateSummary();
        validate();
    }

    function onSeatClick(e) {
        var btn = e.currentTarget;
        var seatId = btn.dataset.id;

        var idx = -1;
        for (var i = 0; i < selectedSeats.length; i++) {
            if (selectedSeats[i].id === seatId) { idx = i; break; }
        }

        if (idx >= 0) {
            selectedSeats.splice(idx, 1);
            btn.classList.remove('selected');
            btn.style.backgroundColor = btn.dataset.color;
        } else {
            if (selectedSeats.length >= maxSelectableSeats) {
                if (capNote) {
                    capNote.style.display = 'block';
                    capNote.textContent = 'Maximum ' + maxSelectableSeats + ' seats per booking.';
                    capNote.style.color = '#e74c3c';
                    setTimeout(function() { capNote.style.display = 'none'; }, 3000);
                }
                return;
            }
            selectedSeats.push({
                id: seatId,
                zone: btn.dataset.zone,
                color: btn.dataset.color
            });
            btn.classList.add('selected');
            btn.style.backgroundColor = '#4caf50';
        }

        updateSummary();
        validate();
    }

    function updateSummary() {
        var count = selectedSeats.length;
        if (qtyInput) qtyInput.value = count;

        if (count === 0) {
            if (summaryEl) summaryEl.style.display = 'none';
            seatDisplay.innerHTML = '<span class="seat-none">Click seats on the map to select</span>';
            seatSectionIn.value = '';
            priceInput.value = '';
            labelInput.value = '';
            return;
        }

        if (summaryEl) summaryEl.style.display = 'block';

        var total = 0;
        var seatLabels = [];
        var zones = [];
        selectedSeats.forEach(function(s) {
            var p = getSeatPrice(s.zone);
            total += p;
            seatLabels.push(s.id);
            if (zones.indexOf(s.zone) === -1) zones.push(s.zone);
        });

        seatSectionIn.value = zones.join(', ');
        priceInput.value = total;
        labelInput.value = seatLabels.join(', ');

        var chips = selectedSeats.map(function(s) {
            return '<span class="seat-chip" style="border-color:' + s.color + '">' +
                s.id + '<small>' + formatPrice(getSeatPrice(s.zone)) + '</small></span>';
        }).join('');

        seatDisplay.innerHTML =
            '<div class="seat-chips-wrap">' + chips + '</div>' +
            '<div class="seat-price">' + formatPrice(total) + '</div>';

        if (sumSeats) sumSeats.textContent = seatLabels.join(', ');
        if (sumDate) sumDate.textContent = selectedDate || '—';
        if (sumType) sumType.textContent = selectedType || '—';
        if (sumQty) sumQty.textContent = count;
        if (sumTotal) sumTotal.textContent = formatPrice(total);
    }

    function validate() {
        var valid = form.last_name.value.trim() &&
                    form.first_name.value.trim() &&
                    form.email.value.trim() &&
                    form.contact_number.value.trim() &&
                    selectedDate &&
                    selectedSeats.length > 0 &&
                    typeInput.value;
        bookBtn.disabled = !valid;
        bookBtn.style.opacity = valid ? '1' : '0.5';
    }

    calBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            calBtns.forEach(function(b) { b.classList.remove('active'); });
            btn.classList.add('active');
            selectedDate = btn.dataset.date;
            eventDateIn.value = selectedDate;

            var info = SCHEDULE[selectedDate];
            if (info) {
                eventNameIn.value = info.title;
                currentVenue = info.venue;
                currentPrices = info.prices || {};
                dayTitle.textContent = info.title + ' — ' + info.venue;
                if (info.battles && info.battles.length > 0) {
                    dayBattles.innerHTML = info.battles.map(function(b) {
                        return '<div class="battle-card"><svg viewBox="0 0 24 24" width="16" height="16" fill="var(--gold)" style="flex-shrink:0"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg><span>' + b + '</span></div>';
                    }).join('');
                } else {
                    dayBattles.innerHTML = '';
                }
                dayInfo.style.display = 'block';
                buildSeatMap();
            }
        });
    });

    typeBtns.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            typeBtns.forEach(function(b) { b.classList.remove('active'); });
            btn.classList.add('active');
            selectedType = btn.dataset.type;
            typeInput.value = selectedType;
            updateSummary();
            document.querySelectorAll('.seat-btn:not(.reserved)').forEach(function(sb) {
                sb.title = sb.dataset.id + ' — ' + sb.dataset.zone + ' — ' + formatPrice(getSeatPrice(sb.dataset.zone));
            });
            validate();
        });
    });

    form.addEventListener('input', validate);
    validate();
});
