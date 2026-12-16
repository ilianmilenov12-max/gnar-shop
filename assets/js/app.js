/**
 * Finder: марка → модел → година.
 * Дървото идва наготово в data-tree, за да няма заявка при всяко избиране.
 */
(function () {
    'use strict';

    document.querySelectorAll('.finder').forEach(function (form) {
        var tree;
        try {
            tree = JSON.parse(form.dataset.tree || '[]');
        } catch (e) {
            return;
        }

        var brandSel = form.querySelector('[data-finder="brand"]');
        var modelSel = form.querySelector('[data-finder="model"]');
        var yearSel  = form.querySelector('[data-finder="year"]');
        if (!brandSel || !modelSel || !yearSel) return;

        function fill(select, options, placeholder) {
            select.innerHTML = '';
            var empty = document.createElement('option');
            empty.value = '';
            empty.textContent = placeholder;
            select.appendChild(empty);

            options.forEach(function (o) {
                var opt = document.createElement('option');
                opt.value = o.value;
                opt.textContent = o.label;
                select.appendChild(opt);
            });
            select.disabled = options.length === 0;
        }

        function brandById(id) {
            return tree.filter(function (b) { return String(b.id) === String(id); })[0];
        }

        function modelById(brand, id) {
            if (!brand) return null;
            return brand.models.filter(function (m) { return String(m.id) === String(id); })[0];
        }

        function onBrand(preselectModel, preselectYear) {
            var brand = brandById(brandSel.value);
            if (!brand) {
                fill(modelSel, [], 'първо марка');
                fill(yearSel, [], 'първо модел');
                return;
            }

            fill(modelSel, brand.models.map(function (m) {
                return { value: m.id, label: m.name };
            }), 'избери…');

            if (preselectModel) {
                modelSel.value = preselectModel;
                onModel(preselectYear);
            } else {
                fill(yearSel, [], 'първо модел');
            }
        }

        function onModel(preselectYear) {
            var brand = brandById(brandSel.value);
            var model = modelById(brand, modelSel.value);
            if (!model) {
                fill(yearSel, [], 'първо модел');
                return;
            }

            var years = [];
            for (var y = model.year_to; y >= model.year_from; y--) {
                years.push({ value: y, label: String(y) });
            }
            fill(yearSel, years, 'избери…');

            if (preselectYear) yearSel.value = preselectYear;
        }

        brandSel.addEventListener('change', function () { onBrand(); });
        modelSel.addEventListener('change', function () { onModel(); });

        // Възстановяване на избора след submit (?brand=&model=&year=)
        var params = new URLSearchParams(window.location.search);
        if (brandSel.value) {
            onBrand(params.get('model'), params.get('year'));
        }
    });

    /* Смяната на начина на плащане презарежда сметката (такса наложен платеж). */
    document.querySelectorAll('[data-payment]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            var url = new URL(window.location.href);
            url.searchParams.set('payment', radio.value);
            window.location.href = url.toString();
        });
    });

    /* Малките снимки сменят голямата. Без JS галерията си остава просто
       редица от снимки — всяка се вижда, само не се уголемява. */
    var thumbs = document.querySelectorAll('.product-thumb');
    var main = document.querySelector('.product-media .pimg-photo img');

    if (main) {
        thumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                main.src = thumb.dataset.full;
                main.alt = thumb.querySelector('img').alt;
                thumbs.forEach(function (t) { t.classList.remove('is-active'); });
                thumb.classList.add('is-active');
            });
        });
    }
})();
