/* ===================== CHATBOT IA & ASESOR DE ESTILO — EL CLÓSET DE NICKY ===================== */
(function () {
  'use strict';

  /* ── DATOS COHERENTES DE LA TIENDA ── */
  const STORE = {
    name: 'El Clóset de Nicky',
    whatsapp: '+507 6000-0000',
    whatsappLink: 'https://wa.me/50760000000?text=Hola%20El%20Cl%C3%B3set%20de%20Nicky%2C%20vengo%20desde%20la%20tienda%20web%20y%20necesito%20asesor%C3%ADa.',
    email: 'info@elclosetdenicky.com',
    yappy: '6000-0000',
    location: 'Las Cumbres, Panamá Norte (Estación del Metro Las Cumbres)',
    instagram: '@elclosetdenicki',
    facebook: 'El Closet de Nicki',
    tiktok: '@elclosetdenicky'
  };

  /* ── ESTADO CONVERSACIONAL ── */
  const chatState = {
    lastTopic: null,
    lastColors: [],
    lastCategory: null,
    catalogLoaded: false,
    catalog: []
  };

  /* ── CARGA SILENCIOSA DEL CATÁLOGO REAL (MySQL vía api_productos.php) ── */
  async function loadLiveCatalog() {
    if (chatState.catalogLoaded) return;
    chatState.catalogLoaded = true;
    try {
      const res = await fetch('api_productos.php');
      if (!res.ok) return;
      const data = await res.json();
      if (Array.isArray(data) && data.length) {
        chatState.catalog = data.map(p => ({
          id: p.id,
          name: p.name || 'Producto',
          price: parseFloat(p.precio_oferta || p.price || 0),
          regularPrice: parseFloat(p.price || 0),
          esOferta: Boolean(p.es_oferta || p.precio_oferta),
          category: (p.category || 'General'),
          marca: p.marca || 'Nicky',
          talla: p.talla || 'Única',
          color: p.color || 'Variado',
          stock: parseInt(p.stock || 0, 10)
        }));
      }
    } catch (e) {
      // Silencioso si no hay servidor PHP activo
    }
  }

  /* ── NORMALIZACIÓN DE TEXTO ── */
  function normalize(str) {
    return (str || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9\s$]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  /* ── MOTOR DE COLORIMETRÍA, TENDENCIAS Y ASESOR DE OUTFITS ── */
  const COLORS = {
    negro:    { label: 'Negro',        neutral: true,  words: ['negro', 'negra', 'negros', 'negras', 'black'] },
    blanco:   { label: 'Blanco',       neutral: true,  words: ['blanco', 'blanca', 'blancos', 'blancas', 'white'] },
    gris:     { label: 'Gris',         neutral: true,  words: ['gris', 'grises', 'plomo', 'ceniza', 'gray', 'grey'] },
    beige:    { label: 'Beige / Arena',neutral: true,  words: ['beige', 'crema', 'arena', 'khaki', 'caqui', 'nude', 'hueso', 'camel'] },
    denim:    { label: 'Denim / Jean', neutral: true,  words: ['denim', 'mezclilla', 'jean', 'jeans', 'vaquero'] },
    rosa:     { label: 'Rosa / Fucsia',neutral: false, words: ['rosa', 'rosado', 'rosada', 'rosados', 'fucsia', 'pink', 'neon'] },
    rojo:     { label: 'Rojo / Vino',  neutral: false, words: ['rojo', 'roja', 'rojos', 'rojas', 'vino', 'tinto', 'borgona', 'red'] },
    azul:     { label: 'Azul / Celeste',neutral: false,words: ['azul', 'azules', 'celeste', 'turquesa', 'blue'] },
    marino:   { label: 'Azul Marino',  neutral: false, words: ['marino', 'navy'] },
    verde:    { label: 'Verde',        neutral: false, words: ['verde', 'verdes', 'menta', 'esmeralda', 'green'] },
    oliva:    { label: 'Verde Oliva',  neutral: false, words: ['oliva', 'militar', 'camo'] },
    cafe:     { label: 'Café / Marrón',neutral: false, words: ['cafe', 'marron', 'chocolate', 'tierra', 'brown'] },
    amarillo: { label: 'Amarillo',     neutral: false, words: ['amarillo', 'amarilla', 'amarillos', 'mostaza', 'yellow'] },
    naranja:  { label: 'Naranja',      neutral: false, words: ['naranja', 'anaranjado', 'terracota', 'orange'] },
    morado:   { label: 'Morado / Lila',neutral: false, words: ['morado', 'morada', 'morados', 'lila', 'purpura', 'violeta', 'purple'] },
    dorado:   { label: 'Dorado',       neutral: false, words: ['dorado', 'oro', 'gold'] },
    plateado: { label: 'Plateado',     neutral: false, words: ['plateado', 'plata', 'silver'] }
  };

  const COLOR_MATCHES = {
    negro:    ['Blanco', 'Rosa Neón', 'Beige / Arena', 'Gris', 'Verde Oliva', 'Rojo'],
    blanco:   ['Negro', 'Denim / Jean', 'Beige', 'Verde Oliva', 'Azul Marino', 'Cualquier tono vivo'],
    gris:     ['Negro', 'Blanco', 'Rosa', 'Azul Marino', 'Vino / Rojo', 'Verde Oliva'],
    beige:    ['Negro', 'Blanco', 'Café / Marrón', 'Verde Oliva', 'Azul Marino', 'Denim'],
    denim:    ['Blanco', 'Negro', 'Gris', 'Beige', 'Rosa', 'Rojo'],
    rosa:     ['Negro', 'Blanco', 'Gris', 'Denim / Jean', 'Beige'],
    rojo:     ['Negro', 'Blanco', 'Denim / Jean', 'Gris', 'Beige'],
    azul:     ['Blanco', 'Beige', 'Gris', 'Negro', 'Café claro'],
    marino:   ['Blanco', 'Beige / Khaki', 'Gris', 'Café', 'Rojo (detalles)'],
    verde:    ['Blanco', 'Negro', 'Beige', 'Denim', 'Gris'],
    oliva:    ['Negro', 'Beige / Khaki', 'Blanco', 'Café', 'Naranja quemado'],
    cafe:     ['Beige / Crema', 'Blanco', 'Verde Oliva', 'Denim', 'Azul Marino'],
    amarillo: ['Negro', 'Denim / Azul', 'Blanco', 'Gris', 'Verde Oliva (si es mostaza)'],
    naranja:  ['Negro', 'Blanco', 'Denim', 'Beige', 'Verde Oliva'],
    morado:   ['Negro', 'Blanco', 'Gris', 'Denim', 'Beige'],
    dorado:   ['Negro', 'Blanco', 'Beige', 'Verde Oliva', 'Azul Marino'],
    plateado: ['Negro', 'Blanco', 'Gris', 'Azul', 'Rosa']
  };

  function detectColors(q) {
    const found = [];
    if (q.includes('azul marino') || q.includes('azul oscuro')) found.push('marino');
    if (q.includes('verde oliva') || q.includes('verde militar')) found.push('oliva');

    const words = q.split(' ');
    for (const [key, cfg] of Object.entries(COLORS)) {
      if (found.includes(key)) continue;
      if (key === 'azul' && found.includes('marino') && !words.includes('celeste')) continue;
      if (key === 'verde' && found.includes('oliva') && !words.includes('menta')) continue;
      if (cfg.words.some(w => words.includes(w))) {
        found.push(key);
      }
    }
    return found;
  }

  function hasStyleIntent(q) {
    const cues = [
      'combina', 'combino', 'combinan', 'combinacion', 'combinaciones', 'combinar',
      'combinarlo', 'combinarla', 'combinaria', 'pega', 'pegan',
      'va bien', 'quedan bien', 'queda bien', 'match', 'queda con', 'quedan con', 'usar con',
      'ponerme', 'pongo', 'outfit', 'outfits', 'pinta', 'look', 'looks', 'vestir', 'vestirme',
      'ocasion', 'fiesta', 'noche', 'universidad', 'cita', 'salida', 'calor', 'tendencia',
      'moda', 'recomiendas', 'recomienda', 'sugieres', 'estilo', 'color', 'colores', 'versatil'
    ];
    return cues.some(c => q.includes(c));
  }

  function evaluateColorPair(c1, c2) {
    const pair = new Set([c1, c2]);
    const has = (a, b) => pair.has(a) && pair.has(b);
    const l1 = COLORS[c1].label;
    const l2 = COLORS[c2].label;

    if (has('negro', 'rosa')) {
      return {
        verdict: '🔥 ¡SÍ combinan brutal!',
        detail: `<strong>${l1} + ${l2}</strong> es literalmente la combinación insignia de <strong>El Clóset de Nicky</strong>. El negro da fuerza y elegancia urbana, y el rosa aporta el toque atrevido.`,
        tip: `Úsalo con 70% negro (hoodie o jeans) + 30% rosa (top, gorra o detalle en sneakers) y remata con tenis blancos o negros.`
      };
    }
    if (has('negro', 'marino')) {
      return {
        verdict: '⚠️ Ojo: es una combinación delicada.',
        detail: `<strong>Negro y Azul Marino</strong> juntos pueden parecer que te vestiste a oscuras si los tonos son muy parecidos.`,
        tip: `Cómo hacerlo funcionar: mete una prenda <strong>blanca</strong> (camiseta básica o sneakers blancos) para cortar entre ambos tonos, o cambia el negro por gris/beige.`
      };
    }
    if (has('negro', 'cafe')) {
      return {
        verdict: '⚠️ Depende del tono de café.',
        detail: `Si el café es muy oscuro (chocolate), choca un poco con el negro. Pero si es <strong>café claro, camel o tierra</strong>, sí se ve muy pro en streetwear.`,
        tip: `Agrégale una camiseta <strong>blanca o crema</strong> debajo para darle luz al outfit.`
      };
    }
    if (has('rojo', 'verde') || has('rojo', 'oliva')) {
      return {
        verdict: pair.has('oliva') ? '⚡ Funciona con cuidado (tono apagado).' : '❌ Mejor evítalo si son tonos vivos.',
        detail: pair.has('oliva')
          ? `<strong>Rojo + Verde Oliva</strong> sí puede funcionar en estilo urbano si el verde es militar apagado y el rojo va solo en un detalle pequeño (gorra o logo).`
          : `<strong>Rojo vivo + Verde vivo</strong> suele dar efecto "árbol de Navidad" y compiten demasiado entre sí.`,
        tip: `Si quieres usar uno de los dos, acompáñalo con <strong>negro, blanco o denim</strong> para un look 100% ganador.`
      };
    }
    if (has('rosa', 'rojo') || has('rosa', 'naranja') || has('rosa', 'verde') || has('rosa', 'amarillo')) {
      return {
        verdict: '⚠️ Combinación arriesgada / muy cargada.',
        detail: `<strong>${l1} y ${l2}</strong> son dos colores llamativos que compiten por la atención.`,
        tip: `Solo funciona en estilo <em>color-block</em> si uno es muy suave (pastel) y usas <strong>blanco o negro</strong> como base principal. Si quieres ir a la segura, cambia uno por negro, gris o denim.`
      };
    }
    if (has('amarillo', 'morado') || has('amarillo', 'naranja') || has('naranja', 'morado')) {
      return {
        verdict: '⚠️ Muy llamativo — úsalo solo con un neutro dominante.',
        detail: `<strong>${l1} + ${l2}</strong> generan muchísimo contraste visual y pueden saturar el look.`,
        tip: `Usa una prenda <strong>negra o blanca</strong> en el 80% del outfit y deja solo uno de esos colores como acento (gorra o sneakers).`
      };
    }
    if (has('oliva', 'beige') || has('oliva', 'cafe') || has('beige', 'cafe')) {
      return {
        verdict: '🔥 ¡Combinan 10/10! (Paleta Earth-Tone)',
        detail: `<strong>${l1} + ${l2}</strong> es de las combinaciones más limpias y tendencia del streetwear actual (estilo cargo/Y2K).`,
        tip: `Un pantalón cargo o jogger ${l1.toLowerCase()} con hoodie o camiseta ${l2.toLowerCase()} + sneakers blancos o crema queda impecable.`
      };
    }
    if (has('marino', 'beige') || has('marino', 'cafe') || has('azul', 'beige') || has('azul', 'cafe')) {
      return {
        verdict: '✅ ¡Sí combinan súper bien!',
        detail: `<strong>${l1} + ${l2}</strong> logran un contraste limpio, fresco y con mucha presencia.`,
        tip: `Ideal para salidas casuales o universidad. Súmale tenis blancos para cerrar el outfit.`
      };
    }
    if (has('dorado', 'plateado')) {
      return {
        verdict: '⚠️ Mejor elige solo un metal.',
        detail: `Mezclar <strong>dorado y plateado</strong> en cadenas o relojes suele verse desordenado.`,
        tip: `Elige <strong>plateado/acero</strong> para looks fríos (negro, gris, azul) o <strong>dorado</strong> para tonos cálidos (beige, café, negro).`
      };
    }

    if (COLORS[c1].neutral || COLORS[c2].neutral) {
      return {
        verdict: '✅ ¡Sí combinan perfecto!',
        detail: `<strong>${l1} + ${l2}</strong> van súper bien juntos porque el tono neutro equilibra el outfit y deja destacar la silueta.`,
        tip: `Aplica la regla <strong>60-30-10</strong>: 60% color base (${COLORS[c1].neutral ? l1 : l2}), 30% secundario y 10% en zapatillas o gorra.`
      };
    }

    return {
      verdict: '⚡ Combinación atrevida (funciona con base neutra).',
      detail: `<strong>${l1} y ${l2}</strong> pueden convivir si no compiten en saturación (uno más oscuro o apagado y el otro como acento).`,
      tip: `Para que se vea profesional y no sobrecargado, acompáñalos con un pantalón o sneakers <strong>blancos, negros o denim</strong>.`
    };
  }

  function searchMatchingProducts(query, colors = []) {
    if (!chatState.catalog.length) return [];
    const q = normalize(query);
    const words = q.split(' ').filter(w => w.length >= 3);

    const budgetMatch = q.match(/(?:menos de|hasta|maximo|bajo|barato de|presupuesto de)\s*\$?\s*(\d+)/);
    const maxPrice = budgetMatch ? parseFloat(budgetMatch[1]) : null;

    const scored = chatState.catalog.map(p => {
      const hay = normalize(`${p.name} ${p.category} ${p.marca} ${p.color}`);
      let s = 0;
      for (const w of words) {
        if (hay.includes(w)) s += 3;
      }
      for (const c of colors) {
        if (COLORS[c].words.some(cw => hay.includes(cw))) s += 4;
      }
      if (maxPrice !== null) {
        if (p.price <= maxPrice) s += 3;
        else s -= 5;
      }
      if ((q.includes('oferta') || q.includes('descuento') || q.includes('barato')) && p.esOferta) s += 2;
      if (p.stock <= 0) s -= 4;
      return { p, s };
    }).filter(x => x.s > 2);

    scored.sort((a, b) => b.s - a.s);
    return scored.slice(0, 3).map(x => x.p);
  }

  function formatProductsHTML(items) {
    if (!items.length) return '';
    return `<br><br>🛍️ <strong>Opciones disponibles ahora en tienda:</strong><br>` + items.map(p =>
      `• <a href="producto.php?id=${p.id}"><strong>${p.name}</strong></a> (${p.marca}) — <strong>$${p.price.toFixed(2)}</strong>`
    ).join('<br>');
  }

  function analyzeStyleAndColors(q) {
    const colors = detectColors(q);
    const styleCue = hasStyleIntent(q);

    // 1. Pregunta con 2 o más colores (ej. "negro con rosado combinan?")
    if (colors.length >= 2) {
      const [c1, c2] = colors;
      chatState.lastColors = [c1, c2];
      chatState.lastTopic = 'colores';
      const evalRes = evaluateColorPair(c1, c2);
      const prods = searchMatchingProducts(q, colors);
      return {
        r: `${evalRes.verdict}<br><br>${evalRes.detail}<br><br>💡 <strong>Tip de estilista:</strong> ${evalRes.tip}${formatProductsHTML(prods)}`,
        q: ['Otro par de colores', '¿Qué tenis le pongo?', 'Colores en tendencia', 'Ver catálogo']
      };
    }

    // 2. Follow-up después de hablar de colores (ej. "y qué tenis le pongo?")
    if (!colors.length && chatState.lastColors.length && (q.includes('tenis') || q.includes('zapatilla') || q.includes('gorra') || q.includes('pantalon') || q.includes('y con'))) {
      const labels = chatState.lastColors.map(c => COLORS[c].label).join(' + ');
      return {
        r: `👟 Para tu combinación de <strong>${labels}</strong>, la jugada más segura y limpia son unas <strong>zapatillas blancas o negras</strong> (ej. Nike Air Force o Vans clásicas).<br><br>Si quieres subir el nivel, agrega una gorra o bolso cruzado que repita uno de los tonos de arriba.`,
        q: ['Ver zapatillas', 'Ver accesorios', 'Colores en tendencia']
      };
    }

    // 3. Pregunta sobre tono de piel
    if (q.includes('piel') || q.includes('moren') || q.includes('triguen') || q.includes('tez') || q.includes('me favorece')) {
      chatState.lastTopic = 'piel';
      return {
        r: `✨ <strong>Colores según tu tono de piel (regla urbana):</strong><br><br>• <strong>Piel morena / trigueña:</strong> Los tonos claros y vibrantes resaltan increíble — prueba <strong>blanco, beige/crema, verde oliva, rosa neón, rojo vino y celeste</strong>.<br>• <strong>Piel clara:</strong> Los contrastes profundos te favorecen muchísimo — prueba <strong>negro, azul marino, gris oscuro, verde militar y burdeos</strong>.<br><br>¿Qué prenda te gustaría combinar?`,
        q: ['Colores que más combinan', 'Outfit para salir', 'Ver catálogo']
      };
    }

    // 4. Pregunta sobre 1 solo color + intención de combinar/outfit
    if (colors.length === 1 && (styleCue || q.includes('con que') || q.includes('que pongo') || q.includes('tengo una') || q.includes('tengo un'))) {
      const c = colors[0];
      chatState.lastColors = [c];
      chatState.lastTopic = 'colores';
      const label = COLORS[c].label;
      const matches = COLOR_MATCHES[c] || ['Negro', 'Blanco', 'Denim'];
      const prods = searchMatchingProducts(q, [c]);
      return {
        r: `🎨 <strong>¿Con qué combina el ${label}?</strong><br><br>Los colores que mejor pegan con <strong>${label}</strong> son:<br>✅ <strong>${matches.join(' · ')}</strong><br><br>👕 <strong>Fórmula de outfit rápido:</strong><br>Si llevas ${label.toLowerCase()} arriba (hoodie o camiseta), combínalo abajo con <strong>jeans denim, cargo beige o jogger negro</strong> y sneakers blancos.${formatProductsHTML(prods)}`,
        q: ['¿Negro con rosa combina?', 'Colores en tendencia', 'Ver catálogo', 'Guía de tallas']
      };
    }

    // 5. Pregunta general sobre colores que más combinan / tendencias actuales
    if (
      q.includes('colores que mas combinan') ||
      q.includes('colores que combinan') ||
      q.includes('que colores combinan') ||
      q.includes('mejores combinaciones') ||
      q.includes('colores en tendencia') ||
      q.includes('colores de moda') ||
      q.includes('otro par de colores') ||
      (q.includes('color') && (q.includes('hoy en dia') || q.includes('tendencia') || q.includes('moda') || q.includes('versatil') || q.includes('mas usan') || q.includes('mas combinan')))
    ) {
      chatState.lastTopic = 'tendencias_colores';
      return {
        r: `🎨 <strong>Los colores que más combinan hoy en día en Streetwear:</strong><br><br><strong>1. Los 5 Neutros Infalibles (combinan con TODO):</strong><br>⚫ Negro · ⚪ Blanco · 🤎 Beige / Arena · 🔘 Gris · 👖 Denim<br><br><strong>2. Las 5 Combinaciones Top del Momento:</strong><br>• 🔥 <strong>Negro + Rosa Neón</strong> (firma de El Clóset de Nicky)<br>• 🪖 <strong>Verde Oliva + Beige / Crema</strong> (tendencia cargo/Y2K)<br>• 🌊 <strong>Azul Marino + Blanco + Café claro</strong> (limpio y urbano)<br>• 🖤 <strong>Gris + Negro + Blanco</strong> (minimalista moderno)<br>• ❤️ <strong>Vino / Rojo + Denim + Blanco</strong> (contraste con actitud)<br><br>💡 Si tienes dos colores en mente, escríbeme cuáles son (ej: <em>"¿azul con café combina?"</em>) y te doy el veredicto al instante.`,
        q: ['¿Negro con rosa combina?', '¿Verde oliva con beige?', 'Outfit para noche', 'Ver catálogo']
      };
    }

    // 6. Cómo combinar una prenda específica (hoodie, cargo, wide leg, sneakers, gorra)
    if (styleCue && (q.includes('hoodie') || q.includes('cargo') || q.includes('wide leg') || q.includes('jogger') || q.includes('bomber') || q.includes('crop'))) {
      chatState.lastTopic = 'prenda';
      if (q.includes('cargo')) {
        return {
          r: `👖 <strong>Cómo combinar un Pantalón Cargo:</strong><br><br>Al ser ancho abajo, equilíbralo arriba con una camiseta básica o boxy fit (blanca, negra o crema) o un hoodie cropped/oversize, y remata con sneakers chunky (Air Force, Jordan o New Balance).`,
          q: ['¿Verde oliva con beige?', 'Ver ropa Hombre', 'Ver ropa Mujer']
        };
      }
      if (q.includes('hoodie')) {
        return {
          r: `🧥 <strong>Cómo combinar un Hoodie Oversize:</strong><br><br>Úsalo con jeans wide leg, joggers slim o cargos + gorra trucker y zapatillas limpias. Si el hoodie es negro o gris, mete un accesorio llamativo (gorra o sneakers con toque de color).`,
          q: ['Colores que más combinan', 'Guía de tallas', 'Ver catálogo']
        };
      }
      return {
        r: `👕 <strong>Fórmula infalible de Streetwear:</strong><br><br>Combina una pieza protagonista (hoodie graphic, cargo o chaqueta bomber) con dos piezas neutras (camiseta básica + tenis blancos o negros) y cierra con gorra o cadena.`,
        q: ['Colores que más combinan', 'Outfit para noche', 'Ver catálogo']
      };
    }

    // 7. Consejos por ocasión o tipo de outfit (sin colores específicos)
    if (styleCue && (q.includes('fiesta') || q.includes('noche') || q.includes('cita') || q.includes('salir') || q.includes('universidad') || q.includes('calor') || q.includes('outfit') || q.includes('pinta') || q.includes('vestir'))) {
      chatState.lastTopic = 'outfit';
      if (q.includes('fiesta') || q.includes('noche') || q.includes('cita')) {
        return {
          r: `🌙 <strong>Outfit recomendado para salir de noche / cita:</strong><br><br>• <strong>Para Él:</strong> Camiseta básica negra o graphic + chaqueta denim/bomber + jeans o cargo negro + sneakers limpios.<br>• <strong>Para Ella:</strong> Crop top o blusa negra/rosa + jeans Wide Leg o vestido ajustado + bolso cruzado + tenis blancos.<br><br>🔥 Toque Nicky: Negro + un detalle en rosa o plateado siempre destaca.`,
          q: ['Ver ropa Hombre', 'Ver ropa Mujer', 'Ver zapatillas', 'Cupones']
        };
      }
      if (q.includes('calor') || q.includes('universidad') || q.includes('diario') || q.includes('casual')) {
        return {
          r: `☀️ <strong>Outfit urbano fresco (ideal para el clima de Panamá):</strong><br><br>• Camiseta oversize de algodón transpirable (blanca, beige o negra)<br>• Short deportivo o cargo ligero / jeans wide leg<br>• Gorra trucker + gafas + zapatillas cómodas (Vans, Converse o Nike).<br><br>¿Prefieres ver opciones para <strong>Hombre</strong> o para <strong>Mujer</strong>?`,
          q: ['Ropa Hombre', 'Ropa Mujer', 'Accesorios', 'Zapatillas']
        };
      }
      return {
        r: `✨ <strong>¡Con gusto te ayudo a armar tu outfit!</strong><br><br>Dime dos cosas y te recomiendo al instante:<br>1. ¿Es para <strong>Hombre o Mujer</strong>?<br>2. ¿Qué colores o prenda tienes en mente (ej. <em>"¿negro con verde oliva combina?"</em>)?`,
        q: ['Colores que más combinan', 'Outfit para noche', 'Outfit fresco diario', 'Ver catálogo']
      };
    }

    return null;
  }

  /* ── MANEJADOR INTELIGENTE Y TOLERANTE DE SALUDOS ── */
  function handleGreeting(q) {
    let salutation = '¡Hola! 👋';
    if (q.includes('buenos dias') || q.includes('buen dia') || q.includes('buenos dia')) salutation = '¡Buenos días! ☀️';
    else if (q.includes('buenas tardes') || q.includes('buenas tarde') || q.includes('buena tarde')) salutation = '¡Buenas tardes! 🌤️';
    else if (q.includes('buenas noches') || q.includes('buenas noche') || q.includes('buena noche')) salutation = '¡Buenas noches! 🌙';
    else if (q.includes('xopa')) salutation = '¡Qué xopá! 😎';

    // Eliminar saludos y cortesías iniciales de forma iterativa ("hola buenas tardes amigo como estas...")
    const greetTokens = /^(hola+|ola+|buenos dias|buen dia|buenos dia|buenas tardes|buenas tarde|buena tarde|buenas noches|buenas noche|buena noche|buenas+|hey+|hi+|hello|saludos|que tal|como estas|como esta|como estan|xopa|que xopa|nicky|bot|amigo|amiga|bro|fren|pana|disculpa|disculpe|oye|oiga|por favor|porfa)\b\s*/i;

    let stripped = q;
    let matchedGreeting = false;
    for (let i = 0; i < 6; i++) {
      const next = stripped.replace(greetTokens, '').trim();
      if (next === stripped) break;
      matchedGreeting = true;
      stripped = next;
    }

    if (!matchedGreeting) return null;

    if (!stripped) {
      return {
        exact: true,
        res: {
          r: `${salutation} Qué gusto saludarte en <strong>${STORE.name}</strong>.<br><br>Soy <strong>Nicky Bot</strong>, tu asesor personal de estilo y compras. Puedes preguntarme con tus propias palabras:<br>• Si dos colores combinan o qué colores están de moda 🎨<br>• Qué outfit armar según la ocasión 👕<br>• Tallas, precios, envíos, Yappy, cupones o nuestra historia 🛍️<br><br>¿En qué te ayudo hoy?`,
          q: ['Colores que más combinan', 'Recomiéndame un outfit', 'Ver productos', 'Cupones activos', 'Envíos en Panamá']
        }
      };
    }

    return { exact: false, salutation, stripped };
  }

  /* ── BASE DE CONOCIMIENTO DE TIENDA (35+ INTENCIONES) ── */
  const KB = [
    {
      id: 'duda_general',
      k: ['tengo una duda', 'una pregunta', 'me ayudas', 'necesito ayuda', 'puedes ayudar', 'asesoria', 'consulta'],
      r: `¡Claro que sí! Estoy aquí para resolver cualquier duda 😊<br><br>Puedes preguntarme cosas como:<br>• <em>"¿Cuáles son los colores que más combinan?"</em><br>• <em>"¿El negro combina con rosado?"</em><br>• <em>"¿Cuánto cuesta el envío a Chiriquí?"</em><br>• <em>"¿Son confiables / qué talla pido?"</em><br><br>Cuéntame, ¿qué necesitas saber?`,
      q: ['Colores que más combinan', 'Tallas', 'Envíos', 'Cupones', 'Asesor WhatsApp']
    },
    {
      id: 'autenticidad_calidad',
      k: ['original', 'originales', 'autentico', 'autentica', 'replica', 'imitacion', 'calidad', 'tela', 'material', 'algodon', 'gramaje', 'encoge', 'despinta'],
      r: `💯 <strong>Calidad y Autenticidad Real:</strong><br><br>• Nuestros hoodies y camisetas están confeccionados en algodón/fleece cómodo y resistente (no se transparentan ni pierden forma fácil).<br>• En marcas como <strong>Nike, Adidas, Puma, Vans, Levi's y Jordan</strong> trabajamos modelos seleccionados con estándar real de calidad.<br>• Además, tienes <strong>7 días de garantía</strong> por cualquier defecto de fábrica.`,
      q: ['Cómo lavar la ropa', 'Devoluciones y garantía', 'Ver catálogo']
    },
    {
      id: 'cuidado_lavado',
      k: ['lavar', 'lavo', 'lavadora', 'secadora', 'limpiar', 'cuidado', 'cuidar', 'mancha', 'mantener'],
      r: `🧼 <strong>Tips de Cuidado para que tu ropa y tenis duren como nuevos:</strong><br><br>• <strong>Hoodies y camisetas estampadas:</strong> Lávalos al revés con agua fría y sécalos a la sombra (evita secadora caliente sobre el estampado).<br>• <strong>Zapatillas:</strong> Cepillo suave + agua tibia con jabón neutro; nunca las metas a la lavadora ni las dejes al sol directo.`,
      q: ['Ver blog de cuidados', 'Ver zapatillas', 'Ver catálogo'],
      actions: [{ label: '📰 Ver Guía en el Blog', href: 'blog.html' }]
    },
    {
      id: 'tratamiento_datos',
      priority: 6,
      k: [
        'tratamiento de datos', 'tratamiento de los datos', 'datos personales', 'politica de privacidad',
        'politicas de privacidad', 'politica de datos', 'politicas de datos', 'proteccion de datos',
        'privacidad', 'ley 81', 'derechos arco', 'arco', 'antai', 'mis datos',
        'eliminar mis datos', 'borrar mis datos', 'uso de datos', 'confidencialidad',
        'politicas de la empresa', 'terminos y condiciones'
      ],
      r: `⚖️ <strong>Política de Privacidad y Tratamiento de Datos (Ley 81 de Panamá):</strong><br><br>En <strong>${STORE.name}</strong> cumplimos estrictamente la <strong>Ley N° 81 de 2019</strong> y el <strong>Decreto Ejecutivo N° 285 de 2021</strong> sobre Protección de Datos Personales:<br><br>🔒 <strong>Uso exclusivo:</strong> Tu nombre, dirección, correo y teléfono se usan únicamente para procesar pedidos, coordinar entregas, darte soporte y enviarte ofertas/drops <em>solo si lo autorizas</em>.<br>🛡️ <strong>Seguridad:</strong> Protegemos tu información con protocolos de cifrado y control de accesos.<br>📋 <strong>Tus Derechos ARCO + Portabilidad:</strong> Puedes solicitar <em>Acceso, Rectificación, Cancelación, Oposición</em> o <em>Portabilidad</em> de tus datos en cualquier momento escribiendo a <strong>${STORE.email}</strong>.`,
      q: ['Política de envíos', 'Devoluciones y garantía', '¿Es seguro comprar?'],
      actions: [
        { label: '📜 Política de Privacidad', href: 'legal.html#politicas' },
        { label: '⚖️ Ver Ley 81 Completa', href: 'legal.html#ley81' }
      ]
    },
    {
      id: 'confianza_seguridad',
      k: ['confiable', 'confiables', 'seguro', 'segura', 'estafa', 'verdad', 'referencias', 'garantizado', 'reales'],
      r: `🔒 <strong>Compra 100% Segura y Transparente:</strong><br><br>• Tenemos <strong>punto físico real</strong> en <strong>Estación del Metro Las Cumbres, Panamá Norte</strong> (puedes retirar y pagar en efectivo al ver tu pedido).<br>• Generamos <strong>factura digital</strong> y código de rastreo en vivo en <em>seguimiento.php</em>.<br>• Tienes <strong>7 días de garantía</strong> para cambios o devoluciones.`,
      q: ['Ver ubicación y mapa', 'Métodos de pago', 'Rastrear pedido'],
      actions: [{ label: '🗺️ Ver Mapa y Contacto', scrollTo: 'ubicacion-mapa' }]
    },
    {
      id: 'apartado_contraentrega',
      priority: 6,
      k: ['apartar', 'aparto', 'abono', 'abonar', 'cuotas', 'contra entrega', 'contraentrega', 'pagar contra entrega', 'pagar al recibir', 'reservar'],
      r: `🤝 <strong>Pago Contra Entrega y Apartados:</strong><br><br>• <strong>En Estación Metro Las Cumbres:</strong> ¡Sí! Puedes retirar tu pedido y pagar en <strong>efectivo</strong> o Yappy al recibirlo.<br>• <strong>Envíos por mensajería / interior:</strong> Se confirman previamente por <strong>Yappy, Tarjeta o PayPal</strong>.<br>• Si quieres reservar una pieza por 24–48 horas, escríbenos por WhatsApp al <strong>${STORE.whatsapp}</strong>.`,
      q: ['Ver ubicación', 'Detalles de Yappy', 'WhatsApp']
    },
    {
      id: 'aplicar_cupon',
      priority: 3,
      k: ['como aplico', 'donde pongo el cupon', 'usar cupon', 'aplicar cupon', 'canjear cupon', 'como usar codigo', 'no me agarra el cupon'],
      r: `🛒 <strong>Cómo aplicar tu cupón paso a paso:</strong><br><br>1. Agrega tus prendas o zapatillas al carrito.<br>2. Haz clic en <strong>"Finalizar Compra"</strong> (o ve a <em>carrito.html</em>).<br>3. En el Paso 3 (<strong>Confirmar Pedido</strong>), escribe el código en el campo <strong>"Código de descuento"</strong>.<br>4. Presiona <strong>"Aplicar"</strong> y verás el descuento reflejado al instante.<br><br>💡 Tip: Los cupones de marca (ej. <strong>NIKE15</strong>) aplican cuando llevas productos de esa marca.`,
      q: ['Ver cupones activos', 'Métodos de pago', 'Ir al carrito'],
      actions: [{ label: '🛒 Ir al Checkout', href: 'carrito.html' }]
    },
    {
      id: 'cupones',
      k: ['cupon', 'cupones', 'descuento', 'codigo', 'codigos', 'promo', 'promocion', 'oferta', 'ofertas', 'rebaja', 'outlet'],
      r: `🎉 <strong>Cupones activos en ${STORE.name}:</strong><br><br>🏷️ <strong>NICKY20</strong> — 20% OFF en tu compra<br>🔥 <strong>NICKY40</strong> — 40% OFF Oferta Flash en tienda<br>💎 <strong>BIENVENIDO25</strong> — 25% OFF al unirte al Club VIP<br>🎁 <strong>ENVIOGRATIS</strong> — Envío gratis sin mínimo<br>👟 <strong>NIKE15</strong> / <strong>ADIDAS20</strong> — Descuentos por marca<br><br>Además, en pedidos mayores a <strong>$50</strong> el envío en Ciudad de Panamá ya es gratis.`,
      q: ['¿Cómo aplico el cupón?', 'Premios por compra', 'Ver ofertas'],
      actions: [
        { label: '📋 Copiar NICKY40', copy: 'NICKY40' },
        { label: '📋 Copiar NICKY20', copy: 'NICKY20' },
        { label: '🔥 Ver Ofertas', href: 'ofertas.html' }
      ]
    },
    {
      id: 'premios',
      k: ['premio', 'premios', 'premiacion', 'puntos', 'recompensa', 'recompensas', 'fidelidad', 'lealtad', 'vip', 'club', 'nivel', 'bronce', 'plata', 'oro'],
      r: `⭐ <strong>Club de Premios "Nicky Rewards":</strong><br><br>Cada compra suma puntos y desbloquea beneficios:<br>🥉 <strong>Bronce</strong> (1ra compra) — Cupón 10% OFF (<strong>NICKY10</strong>)<br>🥈 <strong>Plata</strong> (3+ compras) — Envío gratis permanente + 15% OFF<br>🥇 <strong>Oro</strong> (5+ compras) — 20% OFF fijo + acceso a drops anticipados<br>💎 <strong>VIP</strong> (10+ compras) — Cupón <strong>CLIENTEVIP</strong> (30% OFF) + regalo de cumpleaños y sorteos.`,
      q: ['Crear cuenta', 'Ver sorteos', 'Ver cupones'],
      actions: [{ label: '👤 Registrarme ahora', href: 'registro.php' }]
    },
    {
      id: 'catalogo',
      k: ['producto', 'productos', 'catalogo', 'tienda', 'que venden', 'que tienen', 'coleccion', 'ropa', 'moda', 'marcas'],
      r: `🛍️ <strong>Catálogo Urbano de ${STORE.name}:</strong><br><br>👕 <strong>Hombre</strong> — Hoodies oversize, camisetas, chaquetas bomber/denim, joggers y cargos.<br>👗 <strong>Mujer</strong> — Crop tops, blusas, vestidos, conjuntos y jeans wide leg.<br>👟 <strong>Zapatillas</strong> — Nike, Jordan, Adidas, Puma, Vans, Converse, New Balance y Reebok.<br>👜 <strong>Accesorios</strong> — Gorras trucker, bolsos cruzados, gafas y cadenas.<br><br>✅ Piezas seleccionadas por calidad real y estilo urbano auténtico.`,
      q: ['Zapatillas', 'Ropa Hombre', 'Ropa Mujer', 'Accesorios', 'Precios'],
      actions: [
        { label: '👟 Ver Zapatillas', href: 'zapatillas.html' },
        { label: '👕 Ver Hombre', href: 'hombres.html' },
        { label: '👗 Ver Mujer', href: 'mujer.html' }
      ]
    },
    {
      id: 'zapatillas',
      k: ['zapatilla', 'zapatillas', 'tenis', 'sneaker', 'sneakers', 'zapato', 'zapatos', 'calzado', 'nike', 'adidas', 'jordan', 'puma', 'vans', 'converse', 'new balance', 'reebok'],
      r: `👟 <strong>Zapatillas & Sneakers:</strong><br><br>Trabajamos siluetas icónicas de <strong>Nike</strong> (Air Force, Air Max, Jordan), <strong>Adidas</strong>, <strong>Puma</strong>, <strong>Vans</strong>, <strong>Converse</strong>, <strong>New Balance</strong> y <strong>Reebok</strong>.<br><br>• Tallas disponibles: <strong>35 al 46 EU</strong> (aprox. 5 US a 12 US).<br>• Precios desde <strong>$65 hasta $220</strong>.<br>• Si dudas de cómo combinar tus tenis, ¡pregúntame por colores!`,
      q: ['Guía de tallas', 'Colores que más combinan', 'Cupones de marca'],
      actions: [
        { label: '👟 Ir a Zapatillas', href: 'zapatillas.html' },
        { label: '📰 Guía de cuidado', href: 'blog.html' }
      ]
    },
    {
      id: 'hombre',
      k: ['hombre', 'hombres', 'caballero', 'masculino', 'men', 'chico', 'hoodie', 'sudadera', 'jogger', 'cargo', 'chaqueta', 'camiseta', 'sueter', 'abrigo', 'novio'],
      r: `👕 <strong>Colección Urbana Hombre:</strong><br><br>• <strong>Camisetas básicas y graphic</strong> — $20 a $55<br>• <strong>Hoodies oversize & esenciales</strong> — $40 a $129<br>• <strong>Joggers y pantalones cargo</strong> — $35 a $75<br>• <strong>Chaquetas bomber y denim</strong> — $55 a $175<br><br>Tallas: <strong>XS, S, M, L, XL y XXL</strong> (pantalones 30, 32, 34).`,
      q: ['Guía de tallas', 'Ropa Mujer', 'Ver cupones'],
      actions: [{ label: '👕 Explorar Hombre', href: 'hombres.html' }]
    },
    {
      id: 'mujer',
      k: ['mujer', 'mujeres', 'dama', 'femenino', 'chica', 'ella', 'blusa', 'vestido', 'crop', 'top', 'conjunto', 'novia'],
      r: `👗 <strong>Colección Urbana Mujer:</strong><br><br>• <strong>Crop tops y blusas</strong> — $18 a $45<br>• <strong>Vestidos casuales y de noche</strong> — $35 a $90<br>• <strong>Jeans Wide Leg & Skinny</strong> — $40 a $65<br>• <strong>Hoodies cropped y conjuntos</strong> — $35 a $110<br><br>Tallas: <strong>XS, S, M, L, XL</strong> (jeans 26 a 32).`,
      q: ['Guía de tallas', 'Ropa Hombre', 'Ver cupones'],
      actions: [{ label: '👗 Explorar Mujer', href: 'mujer.html' }]
    },
    {
      id: 'accesorios',
      k: ['accesorio', 'accesorios', 'gorra', 'gorras', 'bolso', 'bolsos', 'cartera', 'mochila', 'gafa', 'gafas', 'lentes', 'cadena', 'cadenas', 'reloj'],
      r: `👜 <strong>Accesorios que elevan tu outfit:</strong><br><br>• Gorras trucker y dad hats desde <strong>$15</strong><br>• Bolsos cruzados (crossbody) y mochilas urbanas<br>• Gafas Night Vision y lentes retro<br>• Cadenas de acero inoxidable<br><br>Casi todos son talla <strong>Única ajustable</strong>, ideales para regalo o completar tu look.`,
      q: ['Ideas para regalo', 'Ver ofertas', 'Envíos'],
      actions: [{ label: '👜 Ver Accesorios', href: 'accesorios.html' }]
    },
    {
      id: 'precios',
      k: ['precio', 'precios', 'costo', 'cuanto vale', 'cuanto cuesta', 'cuanto sale', 'valen', 'economico', 'accesible', 'presupuesto', 'plata'],
      r: `💰 <strong>Precios reales y coherentes (en USD):</strong><br><br>• Accesorios: desde <strong>$15</strong><br>• Camisetas y crop tops: desde <strong>$18 – $25</strong><br>• Hoodies, jeans y cargos: entre <strong>$35 – $129</strong><br>• Zapatillas urbanas: desde <strong>$65 – $220</strong><br><br>Con los cupones <strong>NICKY20</strong> o <strong>NICKY40</strong> ahorras aún más.`,
      q: ['Cupones activos', 'Métodos de pago', 'Envíos']
    },
    {
      id: 'tallas',
      k: ['talla', 'tallas', 'medida', 'medidas', 'size', 'guia', 'tabla', 'me queda', 'grande', 'pequeno', 'oversize', 'corte', 'fit', 'no se mi talla', 'no se la talla'],
      r: `📏 <strong>Guía Rápida de Tallas:</strong><br><br><strong>Ropa Superior / Hoodies:</strong><br>• XS (32-34) · S (36-38) · M (40-42) · L (44-46) · XL (48-50) · XXL (52+)<br><em>*Si dice "Oversize", ya viene holgado; pide tu talla normal.</em><br><br><strong>Pantalones / Jeans:</strong><br>Mujer: 26, 28, 30, 32 | Hombre: 30, 32, 34<br><br><strong>Zapatillas:</strong><br>Del <strong>35 al 46 EU</strong> (si estás entre dos tallas o tienes pie ancho, sube media/una talla).<br><br>🎁 <em>Si es para regalo y no sabes la talla, te recomendamos hoodies oversize o accesorios talla única (tienes 5–7 días para cambiar talla).</em>`,
      q: ['Cambios de talla', 'Asesor por WhatsApp', 'Ver catálogo']
    },
    {
      id: 'stock',
      k: ['stock', 'disponible', 'disponibilidad', 'agotado', 'quedan', 'reposicion', 'restock', 'reponen', 'inventario'],
      r: `📦 <strong>Disponibilidad de Stock:</strong><br><br>Nuestro inventario se actualiza en tiempo real. Al abrir cualquier producto ves las tallas disponibles.<br><br>🔄 Si un modelo se agota, solemos reponerlo cada <strong>10 a 15 días</strong> o anunciar un nuevo Drop limitado.`,
      q: ['Próximos lanzamientos', 'Contactar asesor', 'Ver catálogo']
    },
    {
      id: 'comprar',
      k: ['como compro', 'como comprar', 'hacer pedido', 'hacer un pedido', 'quiero comprar', 'ordenar', 'checkout', 'carrito', 'pasos para comprar'],
      r: `🛍️ <strong>Comprar toma menos de 2 minutos:</strong><br><br>1. Elige tu producto y selecciona tu <strong>talla</strong>.<br>2. Clic en <strong>"Añadir al Carrito"</strong>.<br>3. Abre el carrito 🛒 y pulsa <strong>"Finalizar Compra"</strong>.<br>4. Completa Envío, Pago (Yappy, Tarjeta o Efectivo) y aplica tu cupón.<br>5. ¡Listo! Recibes tu <strong>N° de Pedido</strong> y factura digital.`,
      q: ['Métodos de pago', 'Envíos', 'Aplicar cupón'],
      actions: [{ label: '🛒 Abrir Carrito', href: 'carrito.html' }]
    },
    {
      id: 'cobertura',
      priority: 4,
      k: ['chiriqui', 'colon', 'cocle', 'veraguas', 'herrera', 'los santos', 'bocas del toro', 'darien', 'panama oeste', 'arraijan', 'chorrera', 'interior', 'cobertura', 'provincias', 'uno express', 'envio a chiriqui', 'envio al interior'],
      r: `🇵🇦 <strong>¡Enviamos a todo Panamá!</strong><br><br>📍 <strong>Ciudad de Panamá y Metro:</strong> Mensajería Express ($3.50) en 1–2 días hábiles (GRATIS desde $50).<br>📍 <strong>Panamá Oeste:</strong> 1–2 días hábiles.<br>🌎 <strong>Interior del País</strong> (Chiriquí, Colón, Coclé, Veraguas, Herrera, Los Santos, etc.): Vía <strong>Uno Express</strong> ($6.50) en <strong>2 a 4 días hábiles</strong>.<br>🚇 <strong>Retiro personal:</strong> GRATIS en Estación del Metro Las Cumbres.`,
      q: ['Costo de envío', 'Rastrear pedido', 'Métodos de pago']
    },
    {
      id: 'envios',
      priority: 5,
      k: [
        'envio', 'envios', 'delivery', 'entrega', 'despacho', 'llega', 'cuando llega', 'tarda',
        'demora', 'shipping', 'retiro', 'metro', 'costo de envio', 'costo del envio',
        'cuanto cuesta el envio', 'cuanto sale el envio', 'precio del envio', 'envio gratis',
        'hoy mismo', 'urgente', 'politica de envio', 'politicas de envio', 'politica de envios',
        'politicas de envios', 'metodos de envio', 'servientrega'
      ],
      r: `🚚 <strong>Política y Opciones de Envío (${STORE.name}):</strong><br><br>🚇 <strong>Puntos de Entrega Metro (Líneas 1 y 2 — Estación Las Cumbres):</strong> <strong>GRATIS</strong> coordinando por WhatsApp.<br>🏙️ <strong>Ciudad de Panamá y San Miguelito:</strong> Mensajería motorizada express en <strong>24h</strong> · Tarifa fija <strong>$3.50</strong> (o <strong>GRATIS</strong> en compras mayores a $50).<br>🌎 <strong>Interior del País:</strong> Encomiendas por <strong>Uno Express</strong> o <strong>Servientrega</strong> en <strong>24–48 horas</strong> (2–4 días según zona) · <strong>$6.50</strong>.<br><br>↩️ Además, cuentas con <strong>7 días</strong> para cambios de talla o devolución por defecto (sin costo de envío si es falla de fábrica).`,
      q: ['Envíos al interior', 'Política de devoluciones', 'Rastrear pedido', 'Privacidad y Ley 81'],
      actions: [
        { label: '📦 Ver Política de Envíos', href: 'envios.html' },
        { label: '↩️ Solicitar Devolución', href: 'devolucion.php' }
      ]
    },
    {
      id: 'yappy',
      priority: 2,
      k: ['yappy', 'banco general', 'transferencia', 'comprobante'],
      r: `💚 <strong>Pagar con Yappy (Banco General):</strong><br><br>📱 Número Yappy: <strong>${STORE.yappy}</strong><br><br>Al confirmar tu orden te damos tu N° de Pedido; haces el Yappy, nos mandas el comprobante por WhatsApp al <strong>${STORE.whatsapp}</strong> y despachamos tu paquete al instante.`,
      q: ['Otros métodos de pago', 'Cómo comprar', 'WhatsApp']
    },
    {
      id: 'pagos',
      k: ['pago', 'pagos', 'pagar', 'metodo', 'metodos', 'tarjeta', 'visa', 'mastercard', 'paypal', 'efectivo', 'factura', 'impuesto', 'itbms'],
      r: `💳 <strong>Métodos de Pago 100% Seguros:</strong><br><br>💚 <strong>Yappy</strong> (Banco General · ${STORE.yappy})<br>💳 <strong>Tarjeta</strong> (Visa / Mastercard)<br>🅿️ <strong>PayPal</strong><br>💵 <strong>Efectivo</strong> (al retirar en Estación Metro Las Cumbres)<br><br>🧾 Generamos factura digital automática al confirmar (incluye ITBMS 7% de Panamá).`,
      q: ['Detalles de Yappy', 'Cupones', 'Cómo comprar']
    },
    {
      id: 'rastreo',
      k: ['rastrear', 'rastreo', 'seguimiento', 'tracking', 'donde esta mi pedido', 'estado del pedido', 'mi pedido', 'numero de pedido', 'orden', 'descargar factura', 'ver factura'],
      r: `📦 <strong>Rastrea tu Pedido en Tiempo Real:</strong><br><br>Ingresa tu <strong>N° de Pedido</strong> en nuestra página de Seguimiento o revisa tu historial si iniciaste sesión.<br><br>Para atención urgente escríbenos por WhatsApp al <strong>${STORE.whatsapp}</strong>.`,
      q: ['Devoluciones', 'WhatsApp', 'Mi cuenta'],
      actions: [
        { label: '🚚 Rastrear Pedido', href: 'seguimiento.php' },
        { label: '📄 Ver Mis Compras', href: 'historial.php' }
      ]
    },
    {
      id: 'devoluciones',
      k: ['devolucion', 'devoluciones', 'devolver', 'cambio', 'cambiar', 'garantia', 'defecto', 'danado', 'roto', 'queja', 'reclamo', 'reembolso', 'no me quedo'],
      r: `↩️ <strong>Política de Cambios y Garantía:</strong><br><br>✅ <strong>7 días</strong> desde que recibes tu pedido para reportar cualquier inconveniente.<br>✅ <strong>Defecto o error de envío:</strong> Cambio inmediato sin costo.<br>✅ <strong>Cambio de talla:</strong> Dentro de 5–7 días, sin uso y con etiquetas.<br>❌ No aplica en artículos usados o lavados.`,
      q: ['Rastrear pedido', 'Asesor por WhatsApp', 'Guía de tallas'],
      actions: [
        { label: '↩️ Solicitar Devolución', href: 'devolucion.php' },
        { label: '📋 Política Completa', href: 'envios.html' }
      ]
    },
    {
      id: 'cuenta',
      k: ['cuenta', 'registrar', 'registro', 'login', 'iniciar sesion', 'crear cuenta', 'usuario', 'contrasena', 'clave', 'olvide', 'biometria', 'huella', 'perfil'],
      r: `👤 <strong>Tu Cuenta en ${STORE.name}:</strong><br><br>• Historial de compras y facturas<br>• Seguimiento de pedidos en vivo<br>• Puntos <strong>Nicky Rewards</strong><br>• Inicio de sesión rápido (compatible con biometría)`,
      q: ['Premios por compra', 'Ver cupones'],
      actions: [
        { label: '🚀 Crear Cuenta', href: 'registro.php' },
        { label: '🔑 Iniciar Sesión', href: 'login.html' },
        { label: '🔓 Recuperar Clave', href: 'olvide_contrasena.html' }
      ]
    },
    {
      id: 'ubicacion',
      k: ['ubicacion', 'donde estan', 'donde queda', 'direccion', 'local', 'tienda fisica', 'las cumbres', 'panama norte', 'mapa', 'como llegar', 'punto de retiro', 'estacion'],
      r: `📍 <strong>¿Dónde estamos ubicados?</strong><br><br>Estamos en <strong>${STORE.location}</strong>.<br>Nuestro punto de entrega y Stand Pop-Up se ubica junto a la <strong>Estación del Metro Las Cumbres</strong>.<br><br>🗺️ Puedes ver el mapa interactivo directo en nuestra página principal.`,
      q: ['Horario de atención', 'Envíos a domicilio', 'Contacto'],
      actions: [
        { label: '🗺️ Ver Mapa en la Web', scrollTo: 'ubicacion-mapa' },
        { label: '📍 Abrir Google Maps', href: 'https://www.google.com/maps/search/?api=1&query=Estacion+del+Metro+Las+Cumbres+Panama', external: true }
      ]
    },
    {
      id: 'horario',
      k: ['horario', 'hora', 'horas', 'atienden', 'abren', 'cierran', 'abierto', 'domingo', 'sabado'],
      r: `⏰ <strong>Horario de Atención:</strong><br><br>🟢 <strong>Lunes a Viernes:</strong> 9:00 AM — 7:00 PM<br>🟢 <strong>Sábados:</strong> 9:00 AM — 5:00 PM<br>🔴 <strong>Domingos:</strong> Cerrado en punto físico<br><br>🤖 Tienda web y <strong>Nicky Bot</strong> disponibles <strong>24/7</strong>.`,
      q: ['Ubicación y mapa', 'WhatsApp', 'Envíos']
    },
    {
      id: 'storytelling',
      k: ['historia', 'storytelling', 'quienes son', 'quien es nicky', 'origen', 'proposito', 'mision', 'vision', 'valores', 'pilares', 'manifiesto', 'comunidad'],
      r: `✨ <strong>La Historia de ${STORE.name}:</strong><br><br>Nacimos en <strong>Las Cumbres, Panamá Norte</strong>, cansados de tener que elegir entre pagar sobreprecios absurdos o usar ropa sin identidad.<br><br>Nuestros <strong>6 Pilares</strong>: Auténtico · Real · Coherente · Enfoque en nuestra gente · Trascendente (<em>"No seguimos tendencias, las creamos"</em>) · Comunidad (<strong>El Clóset Crew</strong>).<br><br>🎬 ¡Ya tenemos nuestro <strong>Video Storytelling</strong> en la página principal!`,
      q: ['Programa de Afiliados', 'Lanzamientos y Stand', 'Ver catálogo'],
      actions: [{ label: '🎬 Ver Video Storytelling', scrollTo: 'storytelling-marca' }]
    },
    {
      id: 'lanzamientos',
      k: ['lanzamiento', 'lanzamientos', 'drop', 'drops', 'flyer', 'flyers', 'volante', 'volantes', 'stand', 'feria', 'evento', 'eventos', 'pop up', 'popup', 'activacion'],
      r: `🚀 <strong>Lanzamientos (Drops), Stand Pop-Up & Flyers:</strong><br><br>• <strong>Drops Mensuales:</strong> Ediciones limitadas anunciadas primero al Club VIP.<br>• <strong>Stand Pop-Up:</strong> Activaciones en <strong>Las Cumbres</strong> con QR al catálogo, prueba de tallas y ruleta de cupones.<br>• <strong>Flyers Oficiales:</strong> Disponibles para ver, copiar códigos o imprimir en nuestra web.`,
      q: ['Ver Flyers y Drops', 'Redes sociales', 'Club VIP'],
      actions: [{ label: '📣 Ver Drops y Flyers', scrollTo: 'marketing-ecosistema' }]
    },
    {
      id: 'afiliados',
      k: ['afiliado', 'afiliados', 'afiliacion', 'influencer', 'embajador', 'creador', 'referido', 'referidos', 'ganar dinero', 'comision', 'colaboracion', 'plataformas'],
      r: `🤝 <strong>Programa de Afiliados "Nicky Crew":</strong><br><br>💰 <strong>10% de comisión</strong> por cada venta con tu código.<br>📱 Conectado con <strong>Instagram Shopping, TikTok Shop, WhatsApp Business y Linktree</strong>.<br>💚 Pagos quincenales directo a tu <strong>Yappy</strong>.<br><br>Genera tu código al instante en la sección de Afiliados.`,
      q: ['Ir a Afiliados', 'Redes sociales', 'Contacto'],
      actions: [{ label: '🤝 Unirme como Afiliado', scrollTo: 'afiliados-club' }]
    },
    {
      id: 'ia',
      k: ['bot', 'chatbot', 'ia', 'inteligencia artificial', 'automatizacion', 'robot', 'eres humano', 'eres real', 'tecnologia', 'ecosistema digital', 'habilidades'],
      r: `🤖 <strong>Ecosistema Digital & IA:</strong><br><br>Soy <strong>Nicky Bot</strong>: te asesoro 24/7 con outfits, combinación de colores, tallas, productos reales en stock, envíos y cupones.<br><br>Si prefieres hablar con una persona real de nuestro equipo, pasa directo a WhatsApp aquí abajo 👇`,
      q: ['Colores que más combinan', 'Ver productos', 'Contacto'],
      actions: [{ label: '💬 Ir a WhatsApp humano', href: STORE.whatsappLink, external: true }]
    },
    {
      id: 'redes',
      k: ['instagram', 'facebook', 'tiktok', 'redes', 'social', 'seguir', 'sigueme', 'sorteo', 'sorteos', 'rifa', 'concurso', 'ganar'],
      r: `📱 <strong>¡Únete a nuestra comunidad en redes!</strong><br><br>📸 <strong>Instagram:</strong> ${STORE.instagram}<br>👍 <strong>Facebook:</strong> ${STORE.facebook}<br>🎵 <strong>TikTok:</strong> ${STORE.tiktok}<br><br>🎉 Hacemos <strong>sorteos mensuales</strong> de sneakers, hoodies y cupones entre nuestros seguidores.`,
      q: ['Club de Premios', 'Lanzamientos y Flyers', 'Contacto'],
      actions: [
        { label: '📸 Abrir Instagram', href: 'https://www.instagram.com/elclosetdenicki', external: true },
        { label: '👍 Abrir Facebook', href: 'https://www.facebook.com/El%20closet%20de%20Nicki', external: true }
      ]
    },
    {
      id: 'especial',
      k: ['mayor', 'mayoreo', 'por mayor', 'mayorista', 'emprender', 'regalo', 'regalos', 'gift', 'tarjeta de regalo', 'cumpleanos', 'personalizado'],
      r: `🎁 <strong>Regalos y Pedidos al por Mayor:</strong><br><br>• <strong>Regalos:</strong> Podemos incluir empaque especial de <em>El Clóset de Nicky</em> y nota dedicatoria (¿no sabes su talla? Pregúntame por opciones seguras).<br>• <strong>Por mayor:</strong> Precios especiales desde <strong>6 piezas surtidas</strong>. Escríbenos por WhatsApp para cotizar.`,
      q: ['Contactar por WhatsApp', 'Ver accesorios', 'Cupones'],
      actions: [{ label: '📲 Cotizar por WhatsApp', href: STORE.whatsappLink, external: true }]
    },
    {
      id: 'contacto',
      k: ['contacto', 'contactar', 'comunicar', 'hablar', 'asesor', 'humano', 'persona', 'llamar', 'telefono', 'whatsapp', 'email', 'correo', 'soporte'],
      r: `📞 <strong>Canales Directos de Atención:</strong><br><br>📱 <strong>WhatsApp:</strong> ${STORE.whatsapp}<br>📧 <strong>Correo:</strong> ${STORE.email}<br>📍 <strong>Punto Físico:</strong> ${STORE.location}<br>⏰ <strong>Horario:</strong> Lun–Vie 9am–7pm · Sáb 9am–5pm`,
      q: ['Ubicación y mapa', 'Horarios', 'Rastrear pedido'],
      actions: [{ label: '💬 Abrir WhatsApp', href: STORE.whatsappLink, external: true }]
    },
    {
      id: 'despedida',
      k: ['gracias', 'muchas gracias', 'thank', 'excelente', 'genial', 'perfecto', 'listo', 'ok', 'chao', 'bye', 'hasta luego', 'adios', 'nos vemos', 'crack'],
      r: `¡Con todo gusto! 🛍️ Gracias por escribirnos.<br><br>Recuerda que puedes usar <strong>NICKY20</strong> (20% OFF) o <strong>NICKY40</strong> (40% Flash) en tu próxima compra. ¡Aquí estoy cuando quieras armar otro look! 😎✌️`,
      q: ['Ver catálogo', 'Colores que más combinan', 'Cupones']
    },
    {
      id: 'fallback',
      fallback: true,
      k: [],
      r: `Quiero asegurarme de ayudarte bien 😊 No terminé de entender tu mensaje, pero puedes preguntarme con tus propias palabras cosas como:<br><br>🎨 <em>"¿Cuáles son los colores que más combinan?"</em><br>🖤 <em>"¿El negro combina con rosado?"</em><br>👟 <em>"¿Tienen zapatillas Nike?"</em><br>🚚 <em>"¿Cuánto cuesta el envío?"</em>`,
      q: ['Colores que más combinan', 'Recomiéndame un outfit', 'Ver productos', 'Envíos', 'Cupones', 'Asesor WhatsApp'],
      actions: [{ label: '💬 Preguntar por WhatsApp', href: STORE.whatsappLink, external: true }]
    }
  ];

  /* ── RESOLUCIÓN CONVERSACIONAL UNIFICADA ── */
  function findAnswer(rawInput) {
    const q = normalize(rawInput);
    if (!q) return KB[KB.length - 1];

    // 1. Revisar saludos primero (soporta saludos solos, compuestos o con pregunta detrás)
    let prefix = '';
    let effectiveQ = q;
    const greet = handleGreeting(q);
    if (greet) {
      if (greet.exact) return greet.res;
      prefix = `${greet.salutation} `;
      effectiveQ = greet.stripped;
    }

    // 2. Motor de colorimetría, tendencias y asesor de outfits
    const styleAnswer = analyzeStyleAndColors(effectiveQ);
    if (styleAnswer) {
      if (prefix) styleAnswer.r = prefix + styleAnswer.r;
      return styleAnswer;
    }

    // 3. Puntuación de base de conocimiento KB
    const qWords = new Set(effectiveQ.split(' '));
    let bestItem = null;
    let bestScore = 0;

    for (const item of KB) {
      if (item.fallback) continue;
      let score = 0;
      for (const kw of item.k) {
        const nkw = normalize(kw);
        if (!nkw) continue;
        if (nkw.includes(' ')) {
          if (effectiveQ.includes(nkw)) score += 6 + (item.priority || 0);
        } else {
          if (qWords.has(nkw)) score += 4 + (item.priority || 0);
          else if (effectiveQ.includes(nkw) && nkw.length >= 4) score += 2 + (item.priority || 0);
        }
      }
      if (score > bestScore) {
        bestScore = score;
        bestItem = item;
      }
    }

    // 4. Enriquecer con stock real si pregunta por productos/precios
    const matchedProds = searchMatchingProducts(effectiveQ, detectColors(effectiveQ));
    if (bestItem) {
      const cloned = { ...bestItem };
      if (matchedProds.length && ['catalogo', 'zapatillas', 'hombre', 'mujer', 'accesorios', 'precios'].includes(bestItem.id)) {
        cloned.r += formatProductsHTML(matchedProds);
      }
      if (prefix) cloned.r = prefix + cloned.r;
      return cloned;
    }

    if (matchedProds.length) {
      return {
        r: `${prefix}Encontré estas opciones disponibles en nuestra tienda para lo que buscas:${formatProductsHTML(matchedProds)}<br><br>¿Quieres saber las tallas o cómo combinar alguno?`,
        q: ['Guía de tallas', 'Colores que más combinan', 'Envíos', 'Cupones']
      };
    }

    const fb = { ...KB[KB.length - 1] };
    if (prefix) fb.r = prefix + fb.r;
    return fb;
  }

  /* ── AUTO-INYECCIÓN DEL WIDGET ── */
  function ensureWidgetDOM() {
    if (document.getElementById('nickyChatBtn')) return;

    const wrapper = document.createElement('div');
    wrapper.id = 'nickyChatRoot';
    wrapper.innerHTML = `
      <div id="nickyWelcomeToast" role="status" aria-live="polite">
        <button id="nickyWelcomeToastClose" aria-label="Cerrar aviso">✕</button>
        👋 <strong>¡Hola! Soy Nicky Bot</strong><br>
        Pregúntame si tus colores combinan, qué outfit usar, tallas o cupones 💬
      </div>

      <button id="nickyChatBtn" aria-label="Abrir asistente virtual Nicky Bot" title="Chatea con Nicky Bot">
        💬
        <span id="nickyChatNotif">1</span>
      </button>

      <section id="nickyChatWindow" aria-label="Chat de atención al cliente Nicky Bot">
        <header class="chat-header">
          <div class="chat-header-avatar">🛍️</div>
          <div class="chat-header-info">
            <div class="chat-header-name">Nicky Bot · Asesor IA</div>
            <div class="chat-header-status">En línea 24/7 · Estilo y Atención</div>
          </div>
          <div class="chat-header-actions">
            <button class="chat-close" id="chatResetBtn" title="Reiniciar conversación" aria-label="Reiniciar chat">↺</button>
            <button class="chat-close" id="chatCloseBtn" title="Cerrar chat" aria-label="Cerrar chat">✕</button>
          </div>
        </header>

        <div class="chat-messages" id="chatMessages"></div>

        <div class="chat-typing" id="chatTyping">
          <div class="msg-avatar">🛍️</div>
          <div class="typing-bubble">
            <span class="typing-dot"></span>
            <span class="typing-dot"></span>
            <span class="typing-dot"></span>
          </div>
        </div>

        <div class="chat-quick-replies" id="chatQuickReplies"></div>

        <div class="chat-input-row">
          <input type="text" id="chatInput" placeholder="Ej: ¿Cuáles colores combinan más?" autocomplete="off" />
          <button id="chatSendBtn" aria-label="Enviar mensaje">➤</button>
        </div>
      </section>
    `;
    document.body.appendChild(wrapper);
  }

  /* ── INICIALIZACIÓN DEL DOM ── */
  function initChatbot() {
    ensureWidgetDOM();
    loadLiveCatalog();

    const btn        = document.getElementById('nickyChatBtn');
    const win        = document.getElementById('nickyChatWindow');
    const closeBtn   = document.getElementById('chatCloseBtn');
    const resetBtn   = document.getElementById('chatResetBtn');
    const msgs       = document.getElementById('chatMessages');
    const typing     = document.getElementById('chatTyping');
    const input      = document.getElementById('chatInput');
    const sendBtn    = document.getElementById('chatSendBtn');
    const qrWrap     = document.getElementById('chatQuickReplies');
    const toast      = document.getElementById('nickyWelcomeToast');
    const toastClose = document.getElementById('nickyWelcomeToastClose');

    if (!btn || !win) return;

    let isOpen = false;
    let welcomed = false;

    const WELCOME_MSG = {
      r: `¡Hola! 👋 Bienvenido/a a <strong>${STORE.name}</strong>.<br><br>Soy <strong>Nicky Bot</strong>, tu asesor personal de estilo y compras. Puedes preguntarme con tus propias palabras:<br>• Qué colores están de moda o si <strong>dos colores combinan</strong> 🎨<br>• Qué outfit usar según la ocasión 👕<br>• Tallas, calidad, envíos, Yappy y <strong>cupones</strong> 🏷️<br><br>¿Cómo te puedo ayudar hoy?`,
      q: ['Colores que más combinan', '¿El negro combina con rosado?', 'Recomiéndame un outfit', 'Cupones activos', 'Envíos en Panamá']
    };

    function hideToast() {
      if (toast) toast.classList.remove('show');
    }

    function openChat() {
      isOpen = true;
      win.classList.add('open');
      btn.innerHTML = '✕';
      const n = document.getElementById('nickyChatNotif');
      if (n) n.style.display = 'none';
      hideToast();
      if (!welcomed) {
        welcomed = true;
        setTimeout(() => sendBotMsg(WELCOME_MSG, 300), 200);
      }
      setTimeout(() => input && input.focus(), 300);
    }

    function closeChat() {
      isOpen = false;
      win.classList.remove('open');
      btn.innerHTML = '💬<span id="nickyChatNotif" style="display:none">1</span>';
    }

    function toggleChat() {
      if (isOpen) closeChat();
      else openChat();
    }

    function resetChat() {
      msgs.innerHTML = '';
      qrWrap.innerHTML = '';
      chatState.lastColors = [];
      chatState.lastTopic = null;
      welcomed = true;
      sendBotMsg(WELCOME_MSG, 250);
    }

    function handleAction(action) {
      if (action.copy) {
        navigator.clipboard?.writeText(action.copy).catch(() => {});
        addMsg(`✅ Cupón <strong>${action.copy}</strong> copiado al portapapeles. Pégalo en tu carrito al pagar.`, 'bot');
        return;
      }
      if (action.scrollTo) {
        const homeSec = document.getElementById('section-home');
        if (homeSec && typeof window.showSection === 'function') {
          window.showSection('home');
        }
        const target = document.getElementById(action.scrollTo);
        if (target) {
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
          if (window.innerWidth < 600) closeChat();
        } else {
          window.location.href = 'index.html#' + action.scrollTo;
        }
        return;
      }
      if (action.href) {
        if (action.external) window.open(action.href, '_blank', 'noopener');
        else window.location.href = action.href;
      }
    }

    function addMsg(html, who, actions) {
      const wrap = document.createElement('div');
      wrap.className = `chat-msg ${who}`;

      const av = document.createElement('div');
      av.className = 'msg-avatar';
      av.textContent = who === 'bot' ? '🛍️' : '👤';

      const bub = document.createElement('div');
      bub.className = 'msg-bubble';
      bub.innerHTML = html;

      if (actions && actions.length) {
        const row = document.createElement('div');
        row.className = 'chat-actions-row';
        actions.forEach(act => {
          const aBtn = document.createElement('button');
          aBtn.type = 'button';
          aBtn.className = 'chat-action-btn';
          aBtn.textContent = act.label;
          aBtn.addEventListener('click', () => handleAction(act));
          row.appendChild(aBtn);
        });
        bub.appendChild(row);
      }

      wrap.appendChild(av);
      wrap.appendChild(bub);
      msgs.appendChild(wrap);
      msgs.scrollTop = msgs.scrollHeight;
    }

    function setQuickReplies(replies) {
      qrWrap.innerHTML = '';
      if (!replies || !replies.length) return;
      replies.forEach(r => {
        const qBtn = document.createElement('button');
        qBtn.type = 'button';
        qBtn.className = 'quick-reply';
        qBtn.textContent = r;
        qBtn.addEventListener('click', () => handleSend(r));
        qrWrap.appendChild(qBtn);
      });
    }

    function sendBotMsg(item, customDelay) {
      typing.classList.add('show');
      msgs.scrollTop = msgs.scrollHeight;
      const delay = customDelay ?? (480 + Math.random() * 320);
      setTimeout(() => {
        typing.classList.remove('show');
        addMsg(item.r, 'bot', item.actions);
        setQuickReplies(item.q);
      }, delay);
    }

    function handleSend(text) {
      const t = (text !== undefined ? text : input.value).trim();
      if (!t) return;
      if (text === undefined) input.value = '';
      qrWrap.innerHTML = '';
      addMsg(t.replace(/</g, '&lt;').replace(/>/g, '&gt;'), 'user');
      const answer = findAnswer(t);
      sendBotMsg(answer);
    }

    btn.addEventListener('click', toggleChat);
    closeBtn.addEventListener('click', closeChat);
    if (resetBtn) resetBtn.addEventListener('click', resetChat);
    sendBtn.addEventListener('click', () => handleSend());
    input.addEventListener('keydown', e => {
      if (e.key === 'Enter') {
        e.preventDefault();
        handleSend();
      }
    });

    if (toast) {
      toast.addEventListener('click', e => {
        if (e.target === toastClose) {
          e.stopPropagation();
          hideToast();
        } else {
          openChat();
        }
      });
    }

    setTimeout(() => {
      if (!isOpen) {
        const n = document.getElementById('nickyChatNotif');
        if (n) n.style.display = 'flex';
        if (toast) toast.classList.add('show');
      }
    }, 3500);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initChatbot);
  } else {
    initChatbot();
  }
})();
