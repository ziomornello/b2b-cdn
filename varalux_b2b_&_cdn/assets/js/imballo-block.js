(function(wp) {
    var el = wp.element.createElement;
    var registerBlockType = wp.blocks.registerBlockType;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var PanelBody = wp.components.PanelBody;
    var RangeControl = wp.components.RangeControl;
    var ColorPalette = wp.components.ColorPalette;
    var SelectControl = wp.components.SelectControl;

    var colors = [
        { name: 'Grigio chiaro', color: '#f9fafb' },
        { name: 'Bianco', color: '#ffffff' },
        { name: 'Blu chiaro', color: '#eff6ff' },
        { name: 'Verde chiaro', color: '#f0fdf4' },
        { name: 'Grigio', color: '#e5e7eb' },
        { name: 'Grigio scuro', color: '#d1d5db' },
        { name: 'Blu WP', color: '#0073aa' },
        { name: 'Blu scuro', color: '#1e40af' },
        { name: 'Verde', color: '#059669' },
        { name: 'Rosso', color: '#dc2626' },
        { name: 'Arancione', color: '#ea580c' },
        { name: 'Nero', color: '#1f2937' },
    ];

    registerBlockType('varalux/imballo-panel', {
        title: 'Varalux Imballo & Sottoimballo',
        icon: 'products',
        category: 'woocommerce',
        description: 'Pannello per aggiungere prodotti per imballo e sottoimballo.',
        supports: {
            html: false,
            align: ['left', 'center', 'right', 'wide', 'full'],
        },
        attributes: {
            bgColor: { type: 'string', default: '#f9fafb' },
            borderColor: { type: 'string', default: '#e5e7eb' },
            accentColor: { type: 'string', default: '#0073aa' },
            borderRadius: { type: 'number', default: 12 },
            padding: { type: 'number', default: 20 },
            fontSize: { type: 'number', default: 15 },
            btnSize: { type: 'number', default: 44 },
            iconSize: { type: 'number', default: 42 },
            alignment: { type: 'string', default: 'left' },
            maxWidth: { type: 'number', default: 0 },
        },

        edit: function(props) {
            var attrs = props.attributes;
            var setAttributes = props.setAttributes;

            var boxIcon = el('svg', { width: 20, height: 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2 },
                el('path', { d: 'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z' }),
                el('polyline', { points: '3.27 6.96 12 12.01 20.73 6.96' }),
                el('line', { x1: 12, y1: 22.08, x2: 12, y2: 12 })
            );

            var packIcon = el('svg', { width: 20, height: 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2 },
                el('path', { d: 'M20 12V8H6a2 2 0 0 1-2-2c0-1.1.9-2 2-2h12v4' }),
                el('path', { d: 'M4 6v12c0 1.1.9 2 2 2h14v-4' }),
                el('path', { d: 'M18 12a2 2 0 0 0-2 2c0 1.1.9 2 2 2h4v-4h-4z' })
            );

            function renderRow(icon, title, detail, iconBg) {
                return el('div', { style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '14px 0', borderBottom: '1px solid ' + attrs.borderColor } },
                    el('div', { style: { display: 'flex', alignItems: 'center', gap: '12px', flex: 1 } },
                        el('span', { style: { display: 'flex', alignItems: 'center', justifyContent: 'center', width: attrs.iconSize + 'px', height: attrs.iconSize + 'px', background: iconBg || attrs.accentColor, color: '#fff', borderRadius: '10px' } }, icon),
                        el('div', { style: { display: 'flex', flexDirection: 'column', gap: '2px' } },
                            el('strong', { style: { fontSize: attrs.fontSize + 'px', color: '#1f2937' } }, title),
                            el('span', { style: { fontSize: (attrs.fontSize - 2) + 'px', color: '#6b7280' } }, detail)
                        )
                    ),
                    el('div', { style: { display: 'flex', alignItems: 'center', gap: '14px' } },
                        el('div', { style: { display: 'flex', alignItems: 'center', background: '#fff', border: '1px solid #d1d5db', borderRadius: '10px', overflow: 'hidden' } },
                            el('button', { style: { width: attrs.btnSize + 'px', height: attrs.btnSize + 'px', border: 'none', background: '#fff', fontSize: '20px', fontWeight: 600, color: '#374151', cursor: 'default' } }, '-'),
                            el('span', { style: { minWidth: '48px', textAlign: 'center', fontSize: '16px', fontWeight: 700, color: '#1f2937', borderLeft: '1px solid #e5e7eb', borderRight: '1px solid #e5e7eb', padding: '10px 4px' } }, '0'),
                            el('button', { style: { width: attrs.btnSize + 'px', height: attrs.btnSize + 'px', border: 'none', background: '#fff', fontSize: '20px', fontWeight: 600, color: '#374151', cursor: 'default' } }, '+')
                        ),
                        el('span', { style: { fontSize: '14px', fontWeight: 700, color: '#1f2937', minWidth: '70px', textAlign: 'right' } }, '')
                    )
                );
            }

            var marginStyle = {};
            if (attrs.alignment === 'center') { marginStyle = { marginLeft: 'auto', marginRight: 'auto' }; }
            else if (attrs.alignment === 'right') { marginStyle = { marginLeft: 'auto', marginRight: 0 }; }

            var panelStyle = Object.assign({
                background: attrs.bgColor,
                border: '1px solid ' + attrs.borderColor,
                borderRadius: attrs.borderRadius + 'px',
                padding: attrs.padding + 'px',
                maxWidth: attrs.maxWidth > 0 ? attrs.maxWidth + 'px' : 'none',
            }, marginStyle);

            return el(wp.element.Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, { title: 'Stile Pannello', initialOpen: true },
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Sfondo'),
                        el(ColorPalette, { colors: colors, value: attrs.bgColor, onChange: function(v) { setAttributes({ bgColor: v || '#f9fafb' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Bordo'),
                        el(ColorPalette, { colors: colors, value: attrs.borderColor, onChange: function(v) { setAttributes({ borderColor: v || '#e5e7eb' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Colore accento'),
                        el(ColorPalette, { colors: colors, value: attrs.accentColor, onChange: function(v) { setAttributes({ accentColor: v || '#0073aa' }); } }),
                        el(RangeControl, { label: 'Raggio bordi (px)', value: attrs.borderRadius, onChange: function(v) { setAttributes({ borderRadius: v }); }, min: 0, max: 30 }),
                        el(RangeControl, { label: 'Padding (px)', value: attrs.padding, onChange: function(v) { setAttributes({ padding: v }); }, min: 8, max: 40 })
                    ),
                    el(PanelBody, { title: 'Dimensioni', initialOpen: false },
                        el(RangeControl, { label: 'Font (px)', value: attrs.fontSize, onChange: function(v) { setAttributes({ fontSize: v }); }, min: 12, max: 24 }),
                        el(RangeControl, { label: 'Pulsanti (px)', value: attrs.btnSize, onChange: function(v) { setAttributes({ btnSize: v }); }, min: 32, max: 64 }),
                        el(RangeControl, { label: 'Icona (px)', value: attrs.iconSize, onChange: function(v) { setAttributes({ iconSize: v }); }, min: 28, max: 64 }),
                        el(RangeControl, { label: 'Larghezza max (0 = auto)', value: attrs.maxWidth, onChange: function(v) { setAttributes({ maxWidth: v }); }, min: 0, max: 800, step: 10 })
                    ),
                    el(PanelBody, { title: 'Posizione', initialOpen: false },
                        el(SelectControl, { label: 'Allineamento', value: attrs.alignment, options: [
                            { value: 'left', label: 'Sinistra' },
                            { value: 'center', label: 'Centro' },
                            { value: 'right', label: 'Destra' },
                        ], onChange: function(v) { setAttributes({ alignment: v }); } })
                    )
                ),
                el('div', { style: panelStyle },
                    renderRow(boxIcon, 'Imballo', '24 pezzi per imballo', attrs.accentColor),
                    renderRow(packIcon, 'Sottoimballo', '6 pezzi per sottoimballo', '#059669'),
                    el('div', { style: { display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginTop: attrs.padding + 'px', paddingTop: attrs.padding + 'px', borderTop: '2px solid ' + attrs.accentColor } },
                        el('div', { style: { display: 'flex', alignItems: 'center', gap: '10px' } },
                            el('span', { style: { fontSize: attrs.fontSize + 'px', fontWeight: 600, color: '#374151' } }, 'Totale pezzi:'),
                            el('span', { style: { fontSize: (attrs.fontSize + 7) + 'px', fontWeight: 800, color: attrs.accentColor } }, '0')
                        ),
                        el('span', { style: { fontSize: '18px', fontWeight: 800, color: '#059669' } }, '')
                    )
                )
            );
        },

        save: function() {
            return null;
        },
    });

    registerBlockType('varalux/b2b-popup', {
        title: 'Varalux B2B Popup',
        icon: 'lock',
        category: 'woocommerce',
        description: 'Popup di avviso per utenti non registrati. Personalizza colori, dimensioni e stile.',
        supports: { html: false, multiple: false },
        attributes: {
            bgColor: { type: 'string', default: '#fff' },
            accentColor: { type: 'string', default: '#0073aa' },
            iconBgColor: { type: 'string', default: '#e0f2fe' },
            iconColor: { type: 'string', default: '#0073aa' },
            textColor: { type: 'string', default: '#1f2937' },
            subtextColor: { type: 'string', default: '#6b7280' },
            btnPrimaryBg: { type: 'string', default: '#0073aa' },
            btnSecondaryBg: { type: 'string', default: '#f3f4f6' },
            borderRadius: { type: 'number', default: 16 },
            padding: { type: 'number', default: 32 },
            iconSize: { type: 'number', default: 56 },
            titleFontSize: { type: 'number', default: 20 },
            maxWidth: { type: 'number', default: 420 },
        },
        edit: function(props) {
            var a = props.attributes;
            var set = props.setAttributes;
            return el(wp.element.Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, { title: 'Colori Popup', initialOpen: true },
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Sfondo popup'),
                        el(ColorPalette, { colors: colors, value: a.bgColor, onChange: function(v) { set({ bgColor: v || '#fff' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Colore accento'),
                        el(ColorPalette, { colors: colors, value: a.accentColor, onChange: function(v) { set({ accentColor: v || '#0073aa' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Sfondo icona'),
                        el(ColorPalette, { colors: colors, value: a.iconBgColor, onChange: function(v) { set({ iconBgColor: v || '#e0f2fe' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Colore icona'),
                        el(ColorPalette, { colors: colors, value: a.iconColor, onChange: function(v) { set({ iconColor: v || '#0073aa' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Colore titolo'),
                        el(ColorPalette, { colors: colors, value: a.textColor, onChange: function(v) { set({ textColor: v || '#1f2937' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Colore sottotesto'),
                        el(ColorPalette, { colors: colors, value: a.subtextColor, onChange: function(v) { set({ subtextColor: v || '#6b7280' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Pulsante primario'),
                        el(ColorPalette, { colors: colors, value: a.btnPrimaryBg, onChange: function(v) { set({ btnPrimaryBg: v || '#0073aa' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Pulsante secondario'),
                        el(ColorPalette, { colors: colors, value: a.btnSecondaryBg, onChange: function(v) { set({ btnSecondaryBg: v || '#f3f4f6' }); } })
                    ),
                    el(PanelBody, { title: 'Dimensioni Popup', initialOpen: false },
                        el(RangeControl, { label: 'Raggio bordi (px)', value: a.borderRadius, onChange: function(v) { set({ borderRadius: v }); }, min: 0, max: 30 }),
                        el(RangeControl, { label: 'Padding (px)', value: a.padding, onChange: function(v) { set({ padding: v }); }, min: 16, max: 48 }),
                        el(RangeControl, { label: 'Icona (px)', value: a.iconSize, onChange: function(v) { set({ iconSize: v }); }, min: 32, max: 80 }),
                        el(RangeControl, { label: 'Font titolo (px)', value: a.titleFontSize, onChange: function(v) { set({ titleFontSize: v }); }, min: 16, max: 32 }),
                        el(RangeControl, { label: 'Larghezza max (px)', value: a.maxWidth, onChange: function(v) { set({ maxWidth: v }); }, min: 300, max: 600, step: 10 })
                    )
                ),
                el('div', { style: { background: a.bgColor, borderRadius: a.borderRadius + 'px', padding: a.padding + 'px', maxWidth: a.maxWidth + 'px', border: '1px solid #e5e7eb', boxShadow: '0 4px 12px rgba(0,0,0,0.1)' } },
                    el('div', { style: { width: a.iconSize + 'px', height: a.iconSize + 'px', margin: '0 auto 12px', background: a.iconBgColor, borderRadius: '50%', display: 'flex', alignItems: 'center', justifyContent: 'center' } },
                        el('svg', { width: a.iconSize * 0.5, height: a.iconSize * 0.5, viewBox: '0 0 24 24', fill: 'none', stroke: a.iconColor, strokeWidth: 2 },
                            el('path', { d: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z' })
                        )
                    ),
                    el('h3', { style: { fontSize: a.titleFontSize + 'px', fontWeight: 700, color: a.textColor, textAlign: 'center', margin: '0 0 8px' } }, 'Area riservata B2B'),
                    el('p', { style: { fontSize: '14px', color: a.subtextColor, textAlign: 'center', margin: '0 0 20px', lineHeight: 1.6 } }, 'Per visualizzare i prezzi devi registrarti ed essere approvato.'),
                    el('div', { style: { display: 'flex', flexDirection: 'column', gap: '8px' } },
                        el('div', { style: { padding: '12px', background: a.btnPrimaryBg, color: '#fff', borderRadius: '10px', textAlign: 'center', fontWeight: 600, fontSize: '15px' } }, 'Accedi'),
                        el('div', { style: { padding: '12px', background: a.btnSecondaryBg, color: '#374151', borderRadius: '10px', textAlign: 'center', fontWeight: 600, fontSize: '15px' } }, 'Registrati'),
                        el('div', { style: { padding: '8px', color: '#6b7280', textAlign: 'center', fontSize: '13px' } }, 'Continua senza prezzi')
                    )
                )
            );
        },
        save: function() { return null; },
    });

    registerBlockType('varalux/auth-forms', {
        title: 'Varalux Login & Registrazione',
        icon: 'admin-users',
        category: 'woocommerce',
        description: 'Personalizza lo stile dei form di login e registrazione.',
        supports: { html: false, multiple: false },
        attributes: {
            tabActiveColor: { type: 'string', default: '#0073aa' },
            tabInactiveColor: { type: 'string', default: '#6b7280' },
            cardBg: { type: 'string', default: '#fff' },
            cardBorder: { type: 'string', default: '#e5e7eb' },
            inputBg: { type: 'string', default: '#f9fafb' },
            inputBorder: { type: 'string', default: '#d1d5db' },
            btnColor: { type: 'string', default: '#0073aa' },
            borderRadius: { type: 'number', default: 12 },
            padding: { type: 'number', default: 28 },
            maxWidth: { type: 'number', default: 580 },
            fontSize: { type: 'number', default: 14 },
        },
        edit: function(props) {
            var a = props.attributes;
            var set = props.setAttributes;
            return el(wp.element.Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, { title: 'Colori Form', initialOpen: true },
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Tab attivo'),
                        el(ColorPalette, { colors: colors, value: a.tabActiveColor, onChange: function(v) { set({ tabActiveColor: v || '#0073aa' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Tab inattivo'),
                        el(ColorPalette, { colors: colors, value: a.tabInactiveColor, onChange: function(v) { set({ tabInactiveColor: v || '#6b7280' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Sfondo card'),
                        el(ColorPalette, { colors: colors, value: a.cardBg, onChange: function(v) { set({ cardBg: v || '#fff' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Bordo card'),
                        el(ColorPalette, { colors: colors, value: a.cardBorder, onChange: function(v) { set({ cardBorder: v || '#e5e7eb' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Sfondo input'),
                        el(ColorPalette, { colors: colors, value: a.inputBg, onChange: function(v) { set({ inputBg: v || '#f9fafb' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Bordo input'),
                        el(ColorPalette, { colors: colors, value: a.inputBorder, onChange: function(v) { set({ inputBorder: v || '#d1d5db' }); } }),
                        el('p', { style: { fontWeight: 600, marginBottom: 4 } }, 'Colore pulsante'),
                        el(ColorPalette, { colors: colors, value: a.btnColor, onChange: function(v) { set({ btnColor: v || '#0073aa' }); } })
                    ),
                    el(PanelBody, { title: 'Dimensioni Form', initialOpen: false },
                        el(RangeControl, { label: 'Raggio bordi (px)', value: a.borderRadius, onChange: function(v) { set({ borderRadius: v }); }, min: 0, max: 24 }),
                        el(RangeControl, { label: 'Padding (px)', value: a.padding, onChange: function(v) { set({ padding: v }); }, min: 12, max: 48 }),
                        el(RangeControl, { label: 'Larghezza max (px)', value: a.maxWidth, onChange: function(v) { set({ maxWidth: v }); }, min: 300, max: 800, step: 10 }),
                        el(RangeControl, { label: 'Font (px)', value: a.fontSize, onChange: function(v) { set({ fontSize: v }); }, min: 12, max: 20 })
                    )
                ),
                el('div', { style: { maxWidth: a.maxWidth + 'px', margin: '0 auto' } },
                    el('div', { style: { display: 'flex', borderBottom: '2px solid ' + a.cardBorder } },
                        el('div', { style: { flex: 1, padding: '14px 20px', textAlign: 'center', fontWeight: 600, color: a.tabActiveColor, borderBottom: '3px solid ' + a.tabActiveColor, marginBottom: '-2px', fontSize: a.fontSize + 'px' } }, 'Accedi'),
                        el('div', { style: { flex: 1, padding: '14px 20px', textAlign: 'center', fontWeight: 600, color: a.tabInactiveColor, fontSize: a.fontSize + 'px' } }, 'Registrati')
                    ),
                    el('div', { style: { background: a.cardBg, border: '1px solid ' + a.cardBorder, borderTop: 'none', borderRadius: '0 0 ' + a.borderRadius + 'px ' + a.borderRadius + 'px', padding: a.padding + 'px' } },
                        el('div', { style: { marginBottom: '14px' } },
                            el('label', { style: { display: 'block', fontSize: '13px', fontWeight: 600, color: '#374151', marginBottom: '5px' } }, 'Email'),
                            el('div', { style: { padding: '11px 14px', border: '1px solid ' + a.inputBorder, borderRadius: '8px', background: a.inputBg, fontSize: a.fontSize + 'px', color: '#9ca3af' } }, 'email@esempio.it')
                        ),
                        el('div', { style: { marginBottom: '14px' } },
                            el('label', { style: { display: 'block', fontSize: '13px', fontWeight: 600, color: '#374151', marginBottom: '5px' } }, 'Password'),
                            el('div', { style: { padding: '11px 14px', border: '1px solid ' + a.inputBorder, borderRadius: '8px', background: a.inputBg, fontSize: a.fontSize + 'px', color: '#9ca3af' } }, '********')
                        ),
                        el('div', { style: { padding: '12px 20px', background: a.btnColor, color: '#fff', borderRadius: '10px', textAlign: 'center', fontWeight: 700, fontSize: '15px', marginTop: '8px' } }, 'Accedi')
                    )
                )
            );
        },
        save: function() { return null; },
    });
})(window.wp);