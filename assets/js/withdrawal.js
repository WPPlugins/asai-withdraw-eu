/**
 * ASAI WithdrawEU — Progressive Enhancement & Item Selection Controls
 * Strictly avoids innerHTML; uses framework-native DOM construction.
 */
document.addEventListener('DOMContentLoaded', function () {
	// Enable print button if present
	var printBtn = document.querySelector('[data-asai-wd-print]');
	if (printBtn) {
		printBtn.removeAttribute('hidden');
		printBtn.addEventListener('click', function () {
			window.print();
		});
	}

	// Step 2 item selection interactions
	var step2Form = document.querySelector('[data-asai-wd-step2]');
	if (!step2Form) {
		return;
	}

	var selectAllContainer = step2Form.querySelector('.asai-wd-all');
	var selectAllCheckbox = step2Form.querySelector('[data-asai-wd-all]');
	var itemCheckboxes = step2Form.querySelectorAll('[data-asai-wd-item-check]');
	var qtyInputs = step2Form.querySelectorAll('[data-asai-wd-qty]');
	var summaryBox = step2Form.querySelector('[data-asai-wd-summary]');
	var submitBtn = step2Form.querySelector('.asai-wd-confirm');

	// Wrap inputs in tactile +/- stepper buttons
	qtyInputs.forEach(function (input) {
		var parent = input.parentElement;
		var wrapper = document.createElement('div');
		wrapper.className = 'asai-wd-stepper-control';

		var minusBtn = document.createElement('button');
		minusBtn.type = 'button';
		minusBtn.className = 'asai-wd-stepper-btn asai-wd-stepper-btn--minus';
		minusBtn.setAttribute('aria-label', 'Decrease quantity');
		minusBtn.textContent = '−';

		var plusBtn = document.createElement('button');
		plusBtn.type = 'button';
		plusBtn.className = 'asai-wd-stepper-btn asai-wd-stepper-btn--plus';
		plusBtn.setAttribute('aria-label', 'Increase quantity');
		plusBtn.textContent = '+';

		parent.insertBefore(wrapper, input);
		wrapper.appendChild(minusBtn);
		wrapper.appendChild(input);
		wrapper.appendChild(plusBtn);

		minusBtn.addEventListener('click', function () {
			if (input.disabled) return;
			var current = parseInt(input.value, 10) || 0;
			var min = parseInt(input.getAttribute('min'), 10) || 1;
			if (current > min) {
				input.value = current - 1;
				input.dispatchEvent(new Event('input', { bubbles: true }));
			}
		});

		plusBtn.addEventListener('click', function () {
			if (input.disabled) return;
			var current = parseInt(input.value, 10) || 0;
			var max = parseInt(input.getAttribute('max'), 10) || 1;
			if (current < max) {
				input.value = current + 1;
				input.dispatchEvent(new Event('input', { bubbles: true }));
			}
		});
	});

	// Handle per-item checkbox changes
	itemCheckboxes.forEach(function (chk) {
		chk.addEventListener('change', function () {
			var targetId = chk.getAttribute('data-target');
			var qtyInput = targetId ? document.getElementById(targetId) : null;
			var row = chk.closest('tr');

			if (qtyInput) {
				if (chk.checked) {
					qtyInput.removeAttribute('disabled');
					var max = parseInt(qtyInput.getAttribute('data-max') || qtyInput.getAttribute('max'), 10) || 1;
					if (parseInt(qtyInput.value, 10) <= 0) {
						qtyInput.value = max;
					}
					if (row) row.classList.add('asai-wd-row--selected');
				} else {
					qtyInput.setAttribute('disabled', 'disabled');
					if (row) row.classList.remove('asai-wd-row--selected');
				}
			}

			syncSelectAll();
			updateSummary();
		});
	});

	// Select All toggle
	if (selectAllContainer && selectAllCheckbox) {
		selectAllContainer.removeAttribute('hidden');
		selectAllCheckbox.addEventListener('change', function () {
			var isChecked = selectAllCheckbox.checked;
			itemCheckboxes.forEach(function (chk) {
				if (chk.disabled) return;
				chk.checked = isChecked;
				var targetId = chk.getAttribute('data-target');
				var qtyInput = targetId ? document.getElementById(targetId) : null;
				var row = chk.closest('tr');

				if (qtyInput) {
					if (isChecked) {
						qtyInput.removeAttribute('disabled');
						var max = parseInt(qtyInput.getAttribute('data-max') || qtyInput.getAttribute('max'), 10) || 1;
						qtyInput.value = max;
						if (row) row.classList.add('asai-wd-row--selected');
					} else {
						qtyInput.setAttribute('disabled', 'disabled');
						if (row) row.classList.remove('asai-wd-row--selected');
					}
				}
			});
			updateSummary();
		});
	}

	function syncSelectAll() {
		if (!selectAllCheckbox) return;
		var activeCheckboxes = Array.from(itemCheckboxes).filter(function (chk) {
			return !chk.disabled;
		});
		if (activeCheckboxes.length === 0) return;
		var allChecked = activeCheckboxes.every(function (chk) {
			return chk.checked;
		});
		selectAllCheckbox.checked = allChecked;
	}

	qtyInputs.forEach(function (input) {
		input.addEventListener('input', function () {
			var val = parseInt(input.value, 10);
			var max = parseInt(input.getAttribute('max'), 10) || 1;
			var min = parseInt(input.getAttribute('min'), 10) || 1;

			if (isNaN(val) || val < min) {
				input.value = min;
			} else if (val > max) {
				input.value = max;
			}

			updateSummary();
		});
	});

	function updateSummary() {
		var selected = [];
		var totalUnits = 0;

		itemCheckboxes.forEach(function (chk) {
			if (!chk.checked || chk.disabled) return;
			var targetId = chk.getAttribute('data-target');
			var qtyInput = targetId ? document.getElementById(targetId) : null;
			var count = qtyInput ? (parseInt(qtyInput.value, 10) || 0) : 1;

			if (count > 0) {
				totalUnits += count;
				var row = chk.closest('tr');
				var nameEl = row ? row.querySelector('[data-asai-wd-name]') : null;
				var name = nameEl ? nameEl.textContent.trim() : 'Item';
				selected.push(count + ' × ' + name);
			}
		});

		if (submitBtn) {
			if (selected.length === 0) {
				submitBtn.setAttribute('disabled', 'disabled');
				submitBtn.style.opacity = '0.5';
				submitBtn.style.cursor = 'not-allowed';
			} else {
				submitBtn.removeAttribute('disabled');
				submitBtn.style.opacity = '1';
				submitBtn.style.cursor = 'pointer';
			}
		}

		if (!summaryBox) return;
		summaryBox.replaceChildren();

		if (selected.length === 0) {
			summaryBox.removeAttribute('hidden');
			var notice = document.createElement('span');
			notice.style.color = '#dc2626';
			notice.textContent = (window.asaiWd && window.asaiWd.summaryEmpty)
				? window.asaiWd.summaryEmpty
				: 'Please select at least one item and quantity to declare withdrawal.';
			summaryBox.appendChild(notice);
		} else {
			summaryBox.removeAttribute('hidden');
			var strong = document.createElement('strong');
			strong.textContent = (window.asaiWd && window.asaiWd.summaryLabel)
				? window.asaiWd.summaryLabel + ' '
				: 'Selected for withdrawal: ';
			summaryBox.appendChild(strong);

			var span = document.createElement('span');
			span.textContent = selected.join(', ');
			summaryBox.appendChild(span);
		}
	}

	// Initialize states on load
	syncSelectAll();
	updateSummary();
});
