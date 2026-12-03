#!/usr/bin/env python3
"""Builds W87 Tema industry kits (kit.json + pages/*.html) from the section
builders below. Block markup mirrors the theme's own patterns, so every page
opens cleanly in the block editor. Images come from the cut folders in
project files; pass that folder as the first argument.

Usage: python3 tools/tema-kits.py /mnt/project-files/w87-platform/tema-mockups [kit ...]
"""
import json, os, shutil, sys

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'themes', 'w87-tema', 'kits')
SRC = sys.argv[1] if len(sys.argv) > 1 else '/mnt/project-files/w87-platform/tema-mockups'
W = '"layout":{"type":"constrained","contentSize":"var(--tema-container, 1600px)"}'
PAD = '"style":{"spacing":{"padding":{"top":"var(--wp--preset--spacing--70)","bottom":"var(--wp--preset--spacing--70)"}}}'
PADS = 'style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"'


def img(f):
    return '{{img:' + f + '}}'


def esc(t):
    return t.replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;')


def p(text, cls=None, align=None):
    attrs, klass = {}, []
    if align:
        attrs['align'] = align
        klass.append('has-text-align-' + align)
    if cls:
        attrs['className'] = cls
        klass.append(cls)
    a = (' ' + json.dumps(attrs, separators=(',', ':'))) if attrs else ''
    c = (' class="' + ' '.join(klass) + '"') if klass else ''
    return f'<!-- wp:paragraph{a} -->\n<p{c}>{text}</p>\n<!-- /wp:paragraph -->'


def h(text, level=2, align=None):
    attrs = {}
    if level != 2:
        attrs['level'] = level
    if align:
        attrs['textAlign'] = align
    a = (' ' + json.dumps(attrs, separators=(',', ':'))) if attrs else ''
    c = ' has-text-align-' + align if align else ''
    return f'<!-- wp:heading{a} -->\n<h{level} class="wp-block-heading{c}">{text}</h{level}>\n<!-- /wp:heading -->'


def button(text, link, outline=False):
    if outline:
        return ('<!-- wp:button {"className":"is-style-outline"} -->\n<div class="wp-block-button is-style-outline">'
                f'<a class="wp-block-button__link wp-element-button" href="{link}">{text}</a></div>\n<!-- /wp:button -->')
    return f'<!-- wp:button -->\n<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{link}">{text}</a></div>\n<!-- /wp:button -->'


def buttons(items, center=False):
    a = ' {"layout":{"type":"flex","justifyContent":"center"}}' if center else ''
    inner = '\n\n'.join(button(*b) for b in items)
    return f'<!-- wp:buttons{a} -->\n<div class="wp-block-buttons">{inner}</div>\n<!-- /wp:buttons -->'


def icon(name):
    return (f'<!-- wp:group {{"className":"tema-icon tema-icon--{name}","layout":{{"type":"default"}}}} -->\n'
            f'<div class="wp-block-group tema-icon tema-icon--{name}"></div>\n<!-- /wp:group -->')


def group(inner, cls=None):
    a = f'{{"className":"{cls}","layout":{{"type":"default"}}}}' if cls else '{"layout":{"type":"default"}}'
    c = f' {cls}' if cls else ''
    return f'<!-- wp:group {a} -->\n<div class="wp-block-group{c}">{inner}</div>\n<!-- /wp:group -->'


def column(inner, width=None):
    if width:
        return f'<!-- wp:column {{"width":"{width}"}} -->\n<div class="wp-block-column" style="flex-basis:{width}">{inner}</div>\n<!-- /wp:column -->'
    return f'<!-- wp:column -->\n<div class="wp-block-column">{inner}</div>\n<!-- /wp:column -->'


def columns(cols, cls=None):
    a = f' {{"className":"{cls}"}}' if cls else ''
    c = f' {cls}' if cls else ''
    return f'<!-- wp:columns{a} -->\n<div class="wp-block-columns{c}">' + '\n\n'.join(cols) + '</div>\n<!-- /wp:columns -->'


def wrap(inner, pad=True):
    if pad:
        return f'<!-- wp:group {{{PAD},{W}}} -->\n<div class="wp-block-group" {PADS}>{inner}</div>\n<!-- /wp:group -->'
    return f'<!-- wp:group {{{W}}} -->\n<div class="wp-block-group">{inner}</div>\n<!-- /wp:group -->'


def checks(items):
    li = ''.join(f'<!-- wp:list-item -->\n<li>{esc(i)}</li>\n<!-- /wp:list-item -->' for i in items)
    return f'<!-- wp:list {{"className":"tema-checks"}} -->\n<ul class="wp-block-list tema-checks">{li}</ul>\n<!-- /wp:list -->'


def cover(image, inner, height, cls, center=False):
    just = 'center' if center else ('right' if 'is-text-right' in cls else 'left')
    return (f'<!-- wp:cover {{"url":"{img(image)}","dimRatio":50,"overlayColor":"night","minHeight":{height},"align":"full","className":"{cls}",{W}}} -->\n'
            f'<div class="wp-block-cover alignfull {cls}" style="min-height:{height}px"><span aria-hidden="true" class="wp-block-cover__background has-night-background-color has-background-dim"></span>'
            f'<img class="wp-block-cover__image-background" alt="" src="{img(image)}" data-object-fit="cover"/><div class="wp-block-cover__inner-container">'
            f'<!-- wp:group {{"layout":{{"type":"constrained","contentSize":"{"720px" if center else "620px"}","justifyContent":"{just}"}}}} -->\n'
            f'<div class="wp-block-group">{inner}</div>\n<!-- /wp:group --></div></div>\n<!-- /wp:cover -->')


# Sections -------------------------------------------------------------------

def hero(image, eyebrow, title, lede, btns=None, home=False, right=False):
    """title: plain text; the last word or a part in [brackets] gets the accent."""
    if '[' in title:
        a, rest = title.split('[', 1)
        mark, tail = rest.split(']', 1)
        title_html = f'{esc(a)}<mark class="tema-accent-text">{esc(mark)}</mark>{esc(tail)}'
    else:
        title_html = esc(title)
    inner = p(esc(eyebrow), 'tema-eyebrow') + '\n\n' + h(title_html, 1) + '\n\n' + p(esc(lede), 'tema-lede')
    if btns:
        inner += '\n\n' + buttons([(b[0], b[1], i > 0) for i, b in enumerate(btns)])
    cls = 'tema-hero has-strip' if home else 'tema-hero tema-hero--sub'
    if right:
        cls += ' is-text-right'
    return cover(image, inner, 600 if home else 440, cls)


def strip(items):
    cols = [column(icon(i) + '\n\n' + group(h(esc(t), 3) + '\n\n' + p(esc(x)))) for i, t, x in items]
    return wrap(columns(cols, 'tema-strip tema-reveal'), pad=False)


def offers(items):
    """Panels with checks, a price placeholder and a button."""
    cols = []
    for ic, title, sub, text, ticks, price, btn, link in items:
        head = ('<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap"}} -->\n<div class="wp-block-group">'
                + icon(ic) + '\n\n' + h(esc(title)) + '</div>\n<!-- /wp:group -->')
        foot = ('<!-- wp:group {"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->\n<div class="wp-block-group">'
                + p(price, 'tema-price') + '\n\n' + buttons([(btn, link)]) + '</div>\n<!-- /wp:group -->')
        body = '\n\n'.join([head, h(esc(sub), 4), p(esc(text)), checks(ticks), foot])
        cols.append(column(group(body, 'tema-panel')))
    return wrap(columns(cols, 'tema-overlap'), pad=False)


def gallery(eyebrow, items, shape='photo', title=None):
    """items: (image, title, caption, link). shape: photo (4:3) or square."""
    cols = []
    for image, t, cap, link in items:
        shot = (f'<!-- wp:image {{"sizeSlug":"full","linkDestination":"none","className":"tema-shot"}} -->\n'
                f'<figure class="wp-block-image size-full tema-shot"><img src="{img(image)}" alt="{esc(t)}"/></figure>\n<!-- /wp:image -->')
        body = group(h(esc(t), 3) + '\n\n' + p(f'<a href="{link}">{esc(cap)} →</a>', 'tema-card__link'), 'tema-card__body')
        cols.append(column(group(shot + '\n\n' + body, f'tema-card tema-card--{shape} tema-reveal')))
    head = p(esc(eyebrow), 'tema-eyebrow', 'center')
    if title:
        head += '\n\n' + h(esc(title), 2, 'center')
    return wrap(head + '\n\n' + columns(cols, 'tema-cards'))


def band(title, items):
    cols = [column(h(esc(title)), '30%')]
    cols += [column(group(icon(i) + '\n\n' + p(esc(t)), 'tema-value')) for i, t in items]
    return ('<!-- wp:group {"align":"full","className":"tema-band","style":{"spacing":{"padding":{"top":"64px","bottom":"64px"}}},"gradient":"dawn","textColor":"white",' + W + '} -->\n'
            '<div class="wp-block-group alignfull tema-band has-white-color has-text-color has-dawn-gradient-background has-background" style="padding-top:64px;padding-bottom:64px">'
            '<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"24px"}}}} -->\n<div class="wp-block-columns">' + '\n\n'.join(cols)
            + '</div>\n<!-- /wp:columns --></div>\n<!-- /wp:group -->')


def steps(eyebrow, title, items):
    cols = [column(p(esc(eyebrow), 'tema-eyebrow') + '\n\n' + h(esc(title)), '30%')]
    cols += [column(group(icon(i) + '\n\n' + h(esc(t), 3) + '\n\n' + p(esc(x)), 'tema-step')) for i, t, x in items]
    return wrap(columns(cols, 'tema-steps'))


def media(image, eyebrow, title, text, btn, link, right=False):
    pos = '"mediaPosition":"right",' if right else ''
    cls = ' has-media-on-the-right' if right else ''
    grid = 'auto 55%' if right else '55% auto'
    inner = '\n\n'.join([p(esc(eyebrow), 'tema-eyebrow'), h(esc(title)), p(esc(text)), buttons([(btn, link, True)])])
    return wrap(f'<!-- wp:media-text {{{pos}"mediaType":"image","mediaWidth":55,"verticalAlignment":"center","className":"tema-media"}} -->\n'
                f'<div class="wp-block-media-text is-stacked-on-mobile is-vertically-aligned-center tema-media{cls}" style="grid-template-columns:{grid}">'
                f'<figure class="wp-block-media-text__media"><img src="{img(image)}" alt=""/></figure><div class="wp-block-media-text__content">{inner}</div></div>\n<!-- /wp:media-text -->')


def menu(eyebrow, title, courses):
    """courses: (course name, [(dish, description, price)])."""
    cols = []
    for course, dishes in courses:
        rows = []
        for d, desc, price in dishes:
            rows.append(group(p(f'<strong>{esc(d)}</strong> <span class="tema-menu__price">{price}</span>') + '\n\n' + p(esc(desc), 'tema-menu__desc'), 'tema-menu__item'))
        cols.append(column(h(esc(course), 3) + '\n\n' + '\n\n'.join(rows)))
    return wrap(p(esc(eyebrow), 'tema-eyebrow', 'center') + '\n\n' + h(esc(title), 2, 'center') + '\n\n' + columns(cols, 'tema-menu'))


def cta(title, text, btn, link):
    inner = (h(esc(title), 2, 'center') + '\n\n' + p(esc(text), None, 'center') + '\n\n' + buttons([(btn, link)], center=True))
    return ('<!-- wp:group {"align":"full","className":"tema-band","style":{"spacing":{"padding":{"top":"72px","bottom":"72px"}}},"gradient":"dawn","textColor":"white",' + W + '} -->\n'
            '<div class="wp-block-group alignfull tema-band has-white-color has-text-color has-dawn-gradient-background has-background" style="padding-top:72px;padding-bottom:72px">'
            '<!-- wp:group {"className":"tema-cta","layout":{"type":"constrained"}} -->\n<div class="wp-block-group tema-cta">' + inner
            + '</div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->')


def cta_photo(image, title, text, btn, link):
    inner = h(esc(title), 2, 'center') + '\n\n' + p(esc(text), None, 'center') + '\n\n' + buttons([(btn, link)], center=True)
    return cover(image, inner, 420, 'tema-hero tema-hero--band', center=True)


def contact(title, text, side_title, ticks, email='hello@example.com', form='Add your contact form here (WPForms, Fluent Forms, Contact Form 7 or a form block).'):
    left = group('\n\n'.join([h(esc(title)), p(esc(text)), p(esc(form), 'tema-form-note'), buttons([('Email us', 'mailto:' + email)])]), 'tema-panel')
    right = group('\n\n'.join([h("Let&#039;s connect"), p(f'<a href="mailto:{email}">{email}</a>'), h(esc(side_title), 3), checks(ticks)]), 'tema-panel')
    return wrap(columns([column(left, '58%'), column(right)], 'tema-overlap'), pad=False)


def header_part(cta_text, cta_page):
    """The theme's own header with this kit's call to action."""
    with open(os.path.join(ROOT, '..', 'parts', 'header.html')) as fh:
        html = fh.read()
    old = '<a class="wp-block-button__link wp-element-button" href="/contact/">Start a project →</a>'
    assert old in html, 'header.html changed: update header_part()'
    return html.replace(old, f'<a class="wp-block-button__link wp-element-button" href="{P(cta_page)}">{esc(cta_text)} →</a>')


def footer_part(columns_, tagline, cta_text, cta_page):
    """Footer in the same shape as the footer-columns pattern. columns_: (title, [(text, page)])."""
    def links(items):
        li = ''.join(f'<!-- wp:list-item -->\n<li><a href="{P(pg)}">{esc(t)}</a></li>\n<!-- /wp:list-item -->' for t, pg in items)
        return f'<!-- wp:list -->\n<ul class="wp-block-list">{li}</ul>\n<!-- /wp:list -->'
    brand = ('<!-- wp:group {"layout":{"type":"flex","flexWrap":"nowrap"}} -->\n<div class="wp-block-group"><!-- wp:site-logo {"width":54,"shouldSyncIcon":false} /-->\n\n'
             '<!-- wp:group {"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"flex","orientation":"vertical"}} -->\n<div class="wp-block-group"><!-- wp:site-title {"level":0,"className":"tema-wordmark"} /-->\n\n'
             '<!-- wp:site-tagline {"className":"tema-tagline"} /--></div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->')
    cols = [column(brand, '28%')]
    cols += [column(h(esc(t), 4) + '\n\n' + links(items)) for t, items in columns_]
    cols.append(column(h('Let&#039;s connect', 4) + '\n\n' + p('<a href="mailto:hello@example.com">hello@example.com</a>') + '\n\n' + buttons([(esc(cta_text) + ' →', P(cta_page))])))
    bottom = ('<!-- wp:group {"className":"tema-foot-bot","style":{"spacing":{"padding":{"top":"18px","bottom":"18px"}}},"layout":{"type":"flex","justifyContent":"space-between","flexWrap":"wrap"}} -->\n'
              '<div class="wp-block-group tema-foot-bot" style="padding-top:18px;padding-bottom:18px">' + p('© {{site}}. All rights reserved.') + '\n\n' + p(esc(tagline)) + '</div>\n<!-- /wp:group -->')
    return ('<!-- wp:group {"tagName":"footer","className":"tema-footer","backgroundColor":"night","textColor":"white",' + W + '} -->\n'
            '<footer class="wp-block-group tema-footer has-white-color has-text-color has-night-background-color has-background">'
            '<!-- wp:columns {"style":{"spacing":{"padding":{"top":"60px","bottom":"40px"}}}} -->\n<div class="wp-block-columns">' + '\n\n'.join(cols)
            + '</div>\n<!-- /wp:columns -->\n\n' + bottom + '</footer>\n<!-- /wp:group -->\n')


# Kits -----------------------------------------------------------------------

def kit(slug, folder, meta, pages, site=None):
    out = os.path.join(ROOT, slug)
    if os.path.isdir(out):
        shutil.rmtree(out)
    os.makedirs(out + '/pages')
    os.makedirs(out + '/images')
    src = os.path.join(SRC, folder)
    used = set()
    manifest_pages = []
    for i, (title, pslug, sections) in enumerate(pages):
        html = '\n\n'.join(sections) + '\n'
        for part in html.split('{{img:')[1:]:
            used.add(part.split('}}', 1)[0])
        with open(f'{out}/pages/{pslug}.html', 'w') as fh:
            fh.write(html)
        entry = {'title': title, 'slug': pslug, 'file': pslug + '.html', 'template': 'page-canvas'}
        if i == 0:
            entry['front'] = True
        manifest_pages.append(entry)
    for f in sorted(used):
        shutil.copy(os.path.join(src, f), f'{out}/images/{f}')
    if site:
        with open(out + '/header.html', 'w') as fh:
            fh.write(header_part(*site['cta']))
        with open(out + '/footer.html', 'w') as fh:
            fh.write(footer_part(site['columns'], site['tagline'], *site['cta']))
    data = dict(meta)
    data['features'] = [f'{len(pages)} ready pages: ' + ', '.join(t for t, _, _ in pages),
                        f'{len(used)} royalty-free images made for this kit',
                        'Uses your Noto brand colours and logo',
                        'Native WordPress blocks, editable anywhere',
                        'Its own header button and footer, set when you publish' if site else 'Header and footer from Tema']
    data['pages'] = manifest_pages
    data['images'] = [{'file': f, 'source': 'AI-generated for Wolf 1987 (owned)', 'licence': 'Wolf 1987, licensed with W87 Tema'} for f in sorted(used)]
    with open(out + '/kit.json', 'w') as fh:
        json.dump(data, fh, indent='\t', ensure_ascii=False)
        fh.write('\n')
    return slug, len(pages), len(used)


P = lambda s: '{{page:' + s + '}}'
PRICE = 'From <b>$XX</b>'
KITS = {}

KITS['wellness'] = lambda: kit('wellness', 'wellness-cuts', {
    'name': 'Wellness', 'industry': 'Wellness', 'tagline': 'Spa, health & healing',
    'description': 'A calm, complete website for a spa, massage studio, yoga space or holistic practice: treatments with clear prices, gift cards, your story and an easy way to get in touch.',
    'cover': 'wellness-hero.webp',
    'colors': {'primary': '#b0487f', 'secondary': '#3a8f86', 'accent': '#e7a6c3', 'deep': '#1d1630', 'light': '#f7f1ee', 'highlight': '#d9b26f'},
}, [
    ('Home', 'home', [
        hero('wellness-hero.webp', 'Spa & holistic care', 'Slow down. [Breathe.] Restore.', 'Treatments, movement and quiet time for body and mind, in a space made for calm.', [('Book a treatment', P('contact')), ('See treatments', P('treatments'))], home=True),
        strip([('people', 'Massage', 'Relaxing and deep tissue massage, tailored to you.'), ('target', 'Yoga & movement', 'Small classes and private sessions for every level.'), ('diamond', 'Skin care', 'Facials and rituals with gentle, natural products.'), ('bolt', 'Sound & stillness', 'Sound baths and guided rest to reset your mind.')]),
        gallery('Treatments', [('wellness-massage.webp', 'Massage', 'See massage', P('treatments')), ('wellness-yoga.webp', 'Yoga', 'See classes', P('treatments')), ('wellness-skincare.webp', 'Skin care', 'See facials', P('treatments')), ('wellness-sound.webp', 'Sound bath', 'See sessions', P('treatments'))], title='Choose how you want to feel'),
        band('A place to feel better', [('people', 'Qualified practitioners'), ('diamond', 'Natural products'), ('calendar', 'Easy booking'), ('target', 'Care that fits you')]),
        media('wellness-tea.webp', 'Before and after', 'Time to arrive, time to rest', 'Every visit starts with a warm welcome and ends with tea and a quiet moment. Tell guests what to expect here.', 'Plan your visit', P('contact'), True),
        cta_photo('wellness-calm.webp', 'Give yourself an hour of calm', 'Book online or send us a message. We will find a time that suits you.', 'Book a treatment', P('contact')),
    ]),
    ('Treatments', 'treatments', [
        hero('wellness-services-hero.webp', 'Treatments', 'Care for body [and mind.]', 'Choose a treatment below, or ask us to suggest one for how you feel today.'),
        offers([('people', 'Massage', 'Relax, release, recover', 'Full body, back and shoulders, or deep tissue. Choose 60 or 90 minutes.', ['Relaxing or deep tissue', 'Hot stones on request', 'Warm oils and towels', '60 or 90 minutes'], PRICE, 'Book', P('contact')),
                ('diamond', 'Facials', 'Fresh, healthy skin', 'Cleansing, exfoliation and a mask chosen for your skin type.', ['Skin consultation', 'Natural products', 'Face and scalp massage', '45 or 75 minutes'], PRICE, 'Book', P('contact')),
                ('target', 'Yoga', 'Classes and private sessions', 'Gentle flow, stretch and breath work in small groups or one to one.', ['All levels welcome', 'Mats and props provided', 'Private sessions', 'Class passes'], PRICE, 'Book', P('contact'))]),
        media('wellness-sound.webp', 'Sound & stillness', 'Rest deeper than sleep', 'Singing bowls, gongs and guided relaxation help you let go of a busy day. Describe your sessions here.', 'Ask about sessions', P('contact')),
        steps('Your visit', 'Simple from start to finish', [('calendar', 'Book', 'Pick a treatment and a time that suits you.'), ('people', 'Arrive', 'Come ten minutes early to settle in.'), ('diamond', 'Unwind', 'Enjoy your treatment, with nothing to think about.'), ('target', 'Return', 'Leave refreshed, with tips to keep the feeling.')]),
        cta('Not sure what to choose?', 'Tell us how you feel and we will suggest a treatment.', 'Ask us', P('contact')),
    ]),
    ('About', 'about', [
        hero('wellness-about-hero.webp', 'About us', 'A calm place, [run with care.]', 'Tell your story here: who you are, why you opened and how you look after your guests.', right=True),
        band('What we believe', [('people', 'Every guest is different'), ('diamond', 'Quality over quantity'), ('target', 'Calm, clean spaces'), ('bolt', 'Rest is not a luxury')]),
        media('wellness-team.webp', 'Our team', 'Qualified, kind and unhurried', 'Introduce your practitioners, their training and what they love to do. Add their photos when you are ready.', 'Meet us', P('contact'), True),
        cta_photo('wellness-calm.webp', 'Come and see the space', 'We are happy to show you around before your first visit.', 'Get in touch', P('contact')),
    ]),
    ('Gift Cards', 'gift-cards', [
        hero('wellness-skincare.webp', 'Gift cards', 'The gift of [calm.]', 'A treatment, a class pass or a set amount, beautifully presented.'),
        media('wellness-gift.webp', 'Gift cards', 'For birthdays, thank-yous and just because', 'Choose a treatment or an amount and we will send a card by email or post. Add how your gift cards work here.', 'Order a gift card', P('contact')),
        steps('How it works', 'Three easy steps', [('target', 'Choose', 'Pick a treatment or an amount.'), ('mail', 'Send', 'We send it by email or post, with your message.'), ('calendar', 'Book', 'They book a time that suits them.')]),
        cta('Questions about gift cards?', 'We are happy to help you choose.', 'Contact us', P('contact')),
    ]),
    ('Contact', 'contact', [
        hero('wellness-contact-hero.webp', 'Contact', 'We would love [to hear from you.]', 'Book a treatment, ask a question or plan a visit.', right=True),
        contact('Book or ask a question', 'Tell us what you would like and when. We reply within one business day.', 'What to expect', ['A friendly reply', 'Help choosing a treatment', 'Times that suit you']),
    ]),
], site={'cta': ('Book a treatment', 'contact'), 'tagline': 'Slow down / Breathe / Restore', 'columns': [('Treatments', [('Massage', 'treatments'), ('Facials', 'treatments'), ('Yoga', 'treatments'), ('Sound baths', 'treatments')]), ('Visit', [('About', 'about'), ('Gift cards', 'gift-cards'), ('Contact', 'contact')])]})

KITS['ecommerce'] = lambda: kit('ecommerce', 'ecommerce-cuts', {
    'name': 'E-commerce', 'industry': 'Retail', 'tagline': 'Modern online store',
    'description': 'A modern store front for fashion, accessories, lifestyle or gifts: a bold home page, a collection page, delivery and returns, your story and contact. Product pages come from your shop plugin.',
    'cover': 'shop-hero.webp',
    'colors': {'primary': '#e0157f', 'secondary': '#1f7ae0', 'accent': '#ff6fb5', 'deep': '#0b1024', 'light': '#f4f3f8', 'highlight': '#ffc857'},
}, [
    ('Home', 'home', [
        hero('shop-hero.webp', 'New season', 'Made to be [noticed.]', 'Considered pieces for everyday life. Shop the new collection.', [('Shop the collection', P('shop')), ('Our story', P('about'))], home=True),
        strip([('send', 'Fast delivery', 'Tell customers how quickly you ship.'), ('rocket', 'Easy returns', 'Explain your returns window in one line.'), ('diamond', 'Quality first', 'Materials and makers you are proud of.'), ('people', 'Real support', 'A person answers every message.')]),
        gallery('Best sellers', [('shop-product-bag.webp', 'Leather bag', '$XX · Shop', P('shop')), ('shop-product-shoe.webp', 'Sneaker', '$XX · Shop', P('shop')), ('shop-product-watch.webp', 'Watch', '$XX · Shop', P('shop')), ('shop-product-headphones.webp', 'Headphones', '$XX · Shop', P('shop'))], shape='square', title='Loved by our customers'),
        media('shop-lifestyle.webp', 'The collection', 'Pieces that go everywhere you do', 'Describe your collection and who it is for. Link it to your shop when it is ready.', 'Shop now', P('shop'), True),
        band('Why shop with us', [('send', 'Delivery you can track'), ('rocket', 'Simple returns'), ('diamond', 'Carefully made'), ('people', 'Friendly support')]),
        cta('Be first to hear about new pieces', 'Join the list for launches and offers. No spam.', 'Join the list', P('contact')),
    ]),
    ('Shop', 'shop', [
        hero('shop-collection-hero.webp', 'Shop', 'The [collection.]', 'Show your products here, or connect this page to your shop plugin.'),
        gallery('Accessories', [('shop-product-bag.webp', 'Leather bag', '$XX · View', P('contact')), ('shop-product-watch.webp', 'Watch', '$XX · View', P('contact')), ('shop-product-sunglasses.webp', 'Sunglasses', '$XX · View', P('contact'))], shape='square'),
        gallery('Lifestyle', [('shop-product-shoe.webp', 'Sneaker', '$XX · View', P('contact')), ('shop-product-headphones.webp', 'Headphones', '$XX · View', P('contact')), ('shop-product-candle.webp', 'Scented candle', '$XX · View', P('contact'))], shape='square'),
        cta('Looking for something special?', 'Ask us about gifts, sizes and orders.', 'Ask us', P('contact')),
    ]),
    ('Delivery & Returns', 'delivery', [
        hero('shop-contact-hero.webp', 'Delivery & returns', 'Simple, clear [and fair.]', 'Everything customers need to know before they order.'),
        media('shop-delivery.webp', 'Delivery', 'Packed with care, sent quickly', 'Add your delivery areas, times and costs here. Keep it short and honest.', 'Ask about delivery', P('contact')),
        steps('Returns', 'Changed your mind?', [('mail', 'Tell us', 'Send a message within your returns window.'), ('send', 'Send it back', 'Pack the item and send it with the label.'), ('rocket', 'Refund', 'We refund you as soon as it arrives.')]),
        cta('Still have a question?', 'We are happy to help before and after you order.', 'Contact us', P('contact')),
    ]),
    ('About', 'about', [
        hero('shop-about-hero.webp', 'Our story', 'Small team, [big care.]', 'Tell customers who you are, how you started and what you stand for.', right=True),
        band('What we stand for', [('diamond', 'Made to last'), ('people', 'Fair to makers'), ('target', 'Fewer, better things'), ('send', 'Packed with care')]),
        media('shop-lifestyle.webp', 'Behind the brand', 'From our studio to your door', 'Show your workshop, your makers or your packing table. People love to see the work behind a product.', 'Shop the collection', P('shop'), True),
        cta('Questions about a product?', 'We know every piece we sell.', 'Ask us', P('contact')),
    ]),
    ('Contact', 'contact', [
        hero('shop-contact-hero.webp', 'Contact', 'We are [here to help.]', 'Orders, sizes, gifts or anything else.'),
        contact('Send us a message', 'Tell us your order number if you have one. We reply within one business day.', 'We can help with', ['Orders and delivery', 'Returns and exchanges', 'Gifts and special requests']),
    ]),
], site={'cta': ('Shop now', 'shop'), 'tagline': 'Made to be noticed', 'columns': [('Shop', [('New in', 'shop'), ('Accessories', 'shop'), ('Lifestyle', 'shop'), ('Gifts', 'shop')]), ('Help', [('Delivery & returns', 'delivery'), ('About us', 'about'), ('Contact', 'contact')])]})

KITS['hospitality'] = lambda: kit('hospitality', 'hospitality-cuts', {
    'name': 'Hospitality', 'industry': 'Hospitality', 'tagline': 'Hotels, resorts & venues',
    'description': 'A warm website for a boutique hotel, resort or venue: rooms and suites, dining, events and weddings, and an easy way to ask about dates.',
    'cover': 'hotel-hero.webp',
    'colors': {'primary': '#b8865b', 'secondary': '#6b3fa0', 'accent': '#e0569b', 'deep': '#151026', 'light': '#f7f2ea', 'highlight': '#e7c27d'},
}, [
    ('Home', 'home', [
        hero('hotel-hero.webp', 'Boutique hotel & resort', 'Stay [somewhere special.]', 'Quiet rooms, good food and evenings by the water.', [('Check availability', P('contact')), ('See rooms', P('rooms'))], home=True),
        strip([('globe', 'Rooms & suites', 'Calm, comfortable rooms with a view.'), ('diamond', 'Dining', 'Seasonal menus and a bar for long evenings.'), ('calendar', 'Events', 'Weddings, celebrations and meetings.'), ('people', 'Service', 'A team that remembers your name.')]),
        gallery('Rooms & suites', [('hotel-room-1.webp', 'Double room', 'From $XX a night', P('rooms')), ('hotel-room-2.webp', 'Suite', 'From $XX a night', P('rooms')), ('hotel-room-3.webp', 'Bathrooms', 'See details', P('rooms'))], title='Rest well'),
        media('hotel-dining-hero.webp', 'Dining', 'Dinner worth staying in for', 'Describe your restaurant, opening times and what makes the menu yours.', 'See dining', P('dining'), True),
        band('Why guests come back', [('people', 'Warm, personal service'), ('diamond', 'Thoughtful details'), ('globe', 'A beautiful setting'), ('calendar', 'Easy booking')]),
        cta_photo('hotel-calm.webp', 'Your table on the terrace is waiting', 'Ask about dates and we will help you plan your stay.', 'Check availability', P('contact')),
    ]),
    ('Rooms', 'rooms', [
        hero('hotel-rooms-hero.webp', 'Rooms & suites', 'Room to [unwind.]', 'Every room has a comfortable bed, good light and a quiet view.'),
        offers([('globe', 'Double room', 'Calm and comfortable', 'A peaceful room for two with a balcony.', ['King or twin beds', 'Balcony or terrace', 'Rain shower', 'Breakfast available'], 'From <b>$XX</b> a night', 'Ask for dates', P('contact')),
                ('diamond', 'Suite', 'Space to spread out', 'A separate living area with city or sea views.', ['Separate lounge', 'Bath and shower', 'Evening turndown', 'Late check-out on request'], 'From <b>$XX</b> a night', 'Ask for dates', P('contact'))]),
        gallery('Inside', [('hotel-room-1.webp', 'Double room', 'Ask for dates', P('contact')), ('hotel-room-2.webp', 'Suite lounge', 'Ask for dates', P('contact')), ('hotel-room-3.webp', 'Bathroom', 'Ask for dates', P('contact')), ('hotel-pool.webp', 'Rooftop pool', 'For hotel guests', P('contact'))]),
        cta('Planning a longer stay?', 'Ask about weekly rates and special requests.', 'Contact us', P('contact')),
    ]),
    ('Dining', 'dining', [
        hero('hotel-dining-hero.webp', 'Dining', 'Good food, [long evenings.]', 'Breakfast, dinner and drinks, open to guests and visitors.'),
        gallery('From the kitchen and the bar', [('hotel-dish.webp', 'Seasonal plates', 'See the menu', P('contact')), ('hotel-cocktail.webp', 'Cocktails', 'Bar opening times', P('contact'))], shape='square'),
        media('hotel-pool.webp', 'By the pool', 'Light lunches and cold drinks', 'Describe your pool bar or terrace menu here.', 'Ask about times', P('contact'), True),
        cta('Reserve a table', 'Guests and visitors are welcome. Tell us your date and party size.', 'Reserve', P('contact')),
    ]),
    ('Events', 'events', [
        hero('hotel-event.webp', 'Events & weddings', 'Celebrate [in style.]', 'Weddings, private dinners, birthdays and meetings, planned with you.'),
        steps('Planning', 'From first call to the big day', [('mail', 'Enquire', 'Tell us your date, guests and ideas.'), ('calendar', 'Visit', 'See the spaces and meet the team.'), ('target', 'Plan', 'Menus, flowers, music and timings.'), ('diamond', 'Celebrate', 'We look after everything on the day.')]),
        media('hotel-event.webp', 'Spaces', 'Indoors or under the lights', 'Describe your event spaces, capacities and what is included.', 'Ask about dates', P('contact')),
        cta_photo('hotel-calm.webp', 'Let us host your day', 'Tell us your plans and we will send ideas and prices.', 'Enquire', P('contact')),
    ]),
    ('Contact', 'contact', [
        hero('hotel-contact-hero.webp', 'Contact', 'We look forward [to welcoming you.]', 'Ask about dates, rooms, dining or events.'),
        contact('Check availability', 'Tell us your dates, number of guests and any requests. We reply within one business day.', 'Good to know', ['Check-in and check-out times', 'Parking and arrival', 'Special requests welcome']),
    ]),
], site={'cta': ('Check availability', 'contact'), 'tagline': 'Stay somewhere special', 'columns': [('Stay', [('Rooms & suites', 'rooms'), ('Dining', 'dining'), ('Events & weddings', 'events')]), ('Plan', [('Check availability', 'contact'), ('Contact', 'contact')])]})

KITS['restaurant'] = lambda: kit('restaurant', 'restaurant-cuts', {
    'name': 'Restaurant', 'industry': 'Food & drink', 'tagline': 'Restaurants, cafés & bars',
    'description': 'A website built around the menu and the table: an inviting home page, a menu with clear prices, the bar, private dining and reservations.',
    'cover': 'resto-hero.webp',
    'colors': {'primary': '#a3195b', 'secondary': '#c97b2a', 'accent': '#e2559b', 'deep': '#160c1a', 'light': '#f8f1ec', 'highlight': '#e9b949'},
}, [
    ('Home', 'home', [
        hero('resto-hero.webp', 'Restaurant & bar', 'Seasonal food, [warm evenings.]', 'A neighbourhood restaurant for long dinners, good wine and the people you love.', [('Book a table', P('reservations')), ('See the menu', P('menu'))], home=True),
        strip([('diamond', 'Seasonal menu', 'Changing with what is best each week.'), ('people', 'Wine & cocktails', 'A short list we love, and a bar to linger at.'), ('calendar', 'Private dining', 'A room for celebrations and groups.'), ('globe', 'Terrace', 'Dinner outside on warm evenings.')]),
        gallery('From the kitchen', [('resto-starter.webp', 'Starters', 'See the menu', P('menu')), ('resto-main.webp', 'Mains', 'See the menu', P('menu')), ('resto-pasta.webp', 'Fresh pasta', 'See the menu', P('menu')), ('resto-dessert.webp', 'Desserts', 'See the menu', P('menu'))], shape='square', title='Made here, every day'),
        media('resto-wine.webp', 'Wine & bar', 'A glass, a seat at the bar', 'Describe your wine list, cocktails and bar hours.', 'Visit the bar', P('menu'), True),
        cta_photo('resto-terrace.webp', 'Join us for dinner', 'Book online or call us. Walk-ins welcome when we have space.', 'Book a table', P('reservations')),
    ]),
    ('Menu', 'menu', [
        hero('resto-menu-hero.webp', 'Menu', 'Cooked with [care.]', 'A sample menu. Replace the dishes and prices with your own.'),
        menu('Dinner', 'Our menu', [
            ('Starters', [('Seasonal starter', 'Describe the dish in a few words.', '$XX'), ('Soup of the day', 'Ask your server.', '$XX'), ('Bread & butter', 'Baked here every morning.', '$XX')]),
            ('Mains', [('Main course', 'Describe the dish in a few words.', '$XX'), ('Fresh pasta', 'Made by hand each day.', '$XX'), ('Fish of the day', 'From the market this morning.', '$XX')]),
            ('Desserts', [('House dessert', 'Describe the dish in a few words.', '$XX'), ('Cheese', 'A selection with crackers.', '$XX'), ('Ice cream', 'Ask for today’s flavours.', '$XX')]),
        ]),
        gallery('The bar', [('resto-bar.webp', 'Cocktails', 'Ask for the list', P('reservations')), ('resto-wine.webp', 'Wine', 'By the glass or bottle', P('reservations'))]),
        cta('Dietary needs?', 'Tell us when you book and the kitchen will look after you.', 'Book a table', P('reservations')),
    ]),
    ('About', 'about', [
        hero('resto-about-hero.webp', 'Our story', 'From our kitchen [to your table.]', 'Tell guests who you are, where the food comes from and why you cook.', right=True),
        band('What matters to us', [('diamond', 'Seasonal ingredients'), ('people', 'Local producers'), ('target', 'Cooked to order'), ('globe', 'A warm welcome')]),
        media('resto-contact-hero.webp', 'Find us', 'A door worth opening', 'Describe your neighbourhood, opening hours and how to get here.', 'Plan your visit', P('reservations'), True),
        cta('Hungry yet?', 'We would love to cook for you.', 'Book a table', P('reservations')),
    ]),
    ('Private Dining', 'private-dining', [
        hero('resto-private.webp', 'Private dining', 'Your table, [your occasion.]', 'Birthdays, team dinners and celebrations in our private room.'),
        steps('How it works', 'Easy to plan', [('mail', 'Enquire', 'Tell us your date and number of guests.'), ('diamond', 'Choose', 'Pick a set menu or build your own.'), ('people', 'Enjoy', 'We look after your table all evening.')]),
        media('resto-private.webp', 'The room', 'Seats a group around one long table', 'Add capacity, minimum spend and what is included.', 'Enquire', P('reservations')),
        cta_photo('resto-terrace.webp', 'Or take the terrace', 'Ask about outdoor dining for groups on warm evenings.', 'Enquire', P('reservations')),
    ]),
    ('Reservations', 'reservations', [
        hero('resto-contact-hero.webp', 'Reservations', 'Book [a table.]', 'Tell us when you would like to come and how many you are.'),
        contact('Reserve a table', 'Add your booking form or reservation widget here, or let guests email you. We confirm every booking.', 'Good to know', ['Opening hours', 'Groups and private dining', 'Dietary needs welcome'], form='Add your reservation form here (your booking tool, a form plugin or a form block).'),
    ]),
], site={'cta': ('Book a table', 'reservations'), 'tagline': 'Seasonal food / Warm evenings', 'columns': [('Eat & drink', [('Menu', 'menu'), ('Private dining', 'private-dining'), ('Reservations', 'reservations')]), ('About', [('Our story', 'about'), ('Find us', 'reservations')])]})

KITS['transportation-tourism'] = lambda: kit('transportation-tourism', 'transportation-cuts', {
    'name': 'Transportation & Tourism', 'industry': 'Travel', 'tagline': 'Tours, transfers & travel',
    'description': 'A website for tour operators, safari companies, transfer services and travel agencies: tours, airport and private transfers, your story and enquiries.',
    'cover': 'tour-hero.webp',
    'colors': {'primary': '#e8562a', 'secondary': '#3b2f8f', 'accent': '#e84393', 'deep': '#0e1330', 'light': '#f6f1ea', 'highlight': '#ffc04d'},
}, [
    ('Home', 'home', [
        hero('tour-hero.webp', 'Tours & transfers', 'Go further. [See more.]', 'Guided tours, private transfers and trips planned around you.', [('Plan a trip', P('contact')), ('See tours', P('tours'))], home=True),
        strip([('globe', 'Guided tours', 'Small groups and private trips with local guides.'), ('send', 'Airport transfers', 'On time, every time, day or night.'), ('people', 'Group travel', 'Coaches and vans for teams and events.'), ('calendar', 'Tailor-made trips', 'Your dates, your pace, your interests.')]),
        gallery('Popular tours', [('tour-desert.webp', 'Desert', 'See tour', P('tours')), ('tour-coast.webp', 'Coast road', 'See tour', P('tours')), ('tour-wildlife.webp', 'Wildlife', 'See tour', P('tours')), ('tour-city.webp', 'City lights', 'See tour', P('tours'))], title='Where will you go?'),
        media('tour-transfer.webp', 'Transfers', 'From the airport to your door', 'Describe your fleet, areas you cover and how to book.', 'Book a transfer', P('transfers'), True),
        band('Travel with confidence', [('people', 'Experienced local guides'), ('send', 'Reliable vehicles'), ('calendar', 'Flexible plans'), ('target', 'Clear prices')]),
        cta_photo('tour-calm.webp', 'Ready when you are', 'Tell us where you want to go and we will plan the rest.', 'Plan a trip', P('contact')),
    ]),
    ('Tours', 'tours', [
        hero('tour-tours-hero.webp', 'Tours', 'Roads worth [taking.]', 'Day trips, multi-day tours and private experiences.'),
        offers([('globe', 'Day tours', 'See the highlights', 'Full and half-day trips with pick-up included.', ['Hotel pick-up', 'Local guide', 'Small groups', 'Snacks and water'], 'From <b>$XX</b> per person', 'Enquire', P('contact')),
                ('calendar', 'Multi-day tours', 'Go deeper', 'Two to seven days with handpicked stays.', ['Accommodation', 'All transport', 'Guide throughout', 'Flexible dates'], 'From <b>$XX</b> per person', 'Enquire', P('contact')),
                ('people', 'Private trips', 'Your own itinerary', 'Built around your group, your pace and your interests.', ['Private vehicle', 'Choose your stops', 'Families welcome', 'Any group size'], 'On request', 'Enquire', P('contact'))]),
        gallery('Experiences', [('tour-desert.webp', 'Desert caravan', 'Enquire', P('contact')), ('tour-camp.webp', 'Desert camp', 'Enquire', P('contact')), ('tour-wildlife.webp', 'Safari', 'Enquire', P('contact')), ('tour-coast.webp', 'Coastal drive', 'Enquire', P('contact'))]),
        cta('Not sure which tour?', 'Tell us what you love and we will suggest a route.', 'Ask us', P('contact')),
    ]),
    ('Transfers', 'transfers', [
        hero('tour-transfer.webp', 'Transfers', 'Arrive [relaxed.]', 'Airport, hotel and private transfers with professional drivers.'),
        steps('How it works', 'Booked in minutes', [('mail', 'Request', 'Send your flight or pick-up details.'), ('target', 'Confirm', 'We confirm your driver and price.'), ('send', 'Travel', 'Your driver meets you and takes you there.')]),
        media('tour-fleet.webp', 'Our fleet', 'Cars, vans and coaches', 'Describe your vehicles, seats and luggage space.', 'Book a transfer', P('contact'), True),
        cta('Travelling as a group?', 'Ask about coaches for teams, weddings and events.', 'Ask us', P('contact')),
    ]),
    ('About', 'about', [
        hero('tour-about-hero.webp', 'About us', 'Local people, [big horizons.]', 'Tell travellers who you are, where you operate and why you love it.', right=True),
        band('How we travel', [('people', 'Respect for places and people'), ('target', 'Safety first'), ('globe', 'Local knowledge'), ('calendar', 'Time to enjoy it')]),
        media('tour-camp.webp', 'Beyond the guidebook', 'Places most visitors never see', 'Share the experiences that make your trips different.', 'See tours', P('tours'), True),
        cta_photo('tour-calm.webp', 'Let us show you around', 'Plan a tour with people who know the way.', 'Plan a trip', P('contact')),
    ]),
    ('Contact', 'contact', [
        hero('tour-contact-hero.webp', 'Contact', 'Plan your [next trip.]', 'Tours, transfers and tailor-made travel.'),
        contact('Send an enquiry', 'Tell us your dates, number of travellers and what you would like to see. We reply within one business day.', 'What to expect', ['A clear plan and price', 'Help with dates and routes', 'Changes made easy']),
    ]),
], site={'cta': ('Plan a trip', 'contact'), 'tagline': 'Go further / See more', 'columns': [('Travel', [('Tours', 'tours'), ('Transfers', 'transfers'), ('Private trips', 'tours')]), ('Company', [('About us', 'about'), ('Contact', 'contact')])]})

KITS['music-entertainment'] = lambda: kit('music-entertainment', 'music-cuts', {
    'name': 'Music & Entertainment', 'industry': 'Music', 'tagline': 'Artists, studios & events',
    'description': 'A website for artists, bands, DJs, studios and promoters: music, shows and events, studio services, your story and bookings.',
    'cover': 'music-hero.webp',
    'colors': {'primary': '#d4148a', 'secondary': '#00a3ff', 'accent': '#8b5cf6', 'deep': '#07071a', 'light': '#f1f0fa', 'highlight': '#ffd23f'},
}, [
    ('Home', 'home', [
        hero('music-hero.webp', 'Live · Studio · Events', 'Turn it [up.]', 'Music, shows and nights to remember.', [('Book us', P('contact')), ('Upcoming shows', P('events'))], home=True),
        strip([('bolt', 'Live shows', 'Concerts, festivals and club nights.'), ('target', 'Studio', 'Recording, mixing and production.'), ('people', 'Private events', 'Weddings, parties and brand events.'), ('globe', 'Releases', 'New music on every platform.')]),
        gallery('Latest', [('music-vinyl.webp', 'New release', 'Listen', P('music')), ('music-guitar.webp', 'Live sessions', 'Watch', P('music')), ('music-headphones.webp', 'Studio diaries', 'Read', P('music'))], shape='square', title='New music'),
        media('music-crowd.webp', 'Events', 'Nights people talk about', 'Describe your shows, residencies or the events you run.', 'See events', P('events'), True),
        cta_photo('music-calm.webp', 'Bring the music to your event', 'Tell us your date, venue and crowd.', 'Book us', P('contact')),
    ]),
    ('Music', 'music', [
        hero('music-studio-hero.webp', 'Music', 'Hear it [first.]', 'Releases, sessions and playlists. Embed your players here.'),
        gallery('Releases', [('music-vinyl.webp', 'Latest single', 'Listen', P('music')), ('music-keys.webp', 'EP', 'Listen', P('music')), ('music-guitar.webp', 'Live session', 'Watch', P('music'))], shape='square'),
        media('music-headphones.webp', 'Listen everywhere', 'Stream, buy or download', 'Add links to your music on streaming platforms and your store.', 'Get in touch', P('contact')),
        cta('Want to work together?', 'Features, remixes, sync and collaborations.', 'Contact us', P('contact')),
    ]),
    ('Events', 'events', [
        hero('music-about-hero.webp', 'Events', 'See it [live.]', 'Upcoming shows, festivals and club nights. Add your dates below.', right=True),
        offers([('calendar', 'Next show', 'Venue name, city', 'Add the date, doors time and ticket link for your next show.', ['Date and time', 'Venue and city', 'Age limit', 'Support acts'], 'Tickets <b>$XX</b>', 'Get tickets', P('contact')),
                ('calendar', 'Festival', 'Festival name, city', 'Add the festival date, your stage and set time.', ['Date', 'Stage and set time', 'Ticket link', 'Line-up'], 'Tickets <b>$XX</b>', 'Get tickets', P('contact'))]),
        media('music-dj.webp', 'Private events', 'Your party, our sound', 'Weddings, launches and private parties. Describe what you offer.', 'Book us', P('contact'), True),
        cta_photo('music-calm.webp', 'Never miss a show', 'Join the list for dates and early tickets.', 'Join the list', P('contact')),
    ]),
    ('Studio', 'studio', [
        hero('music-studio-hero.webp', 'Studio', 'Make it [sound right.]', 'Recording, mixing, mastering and production.', right=True),
        steps('Sessions', 'From idea to release', [('mail', 'Talk', 'Tell us about your project.'), ('target', 'Record', 'Track in a calm, well-equipped room.'), ('gear', 'Mix', 'Shape the sound until it feels right.'), ('rocket', 'Release', 'Master and deliver for every platform.')]),
        gallery('The room', [('music-keys.webp', 'Keys & synths', 'Ask about gear', P('contact')), ('music-headphones.webp', 'Control room', 'Ask about rates', P('contact')), ('music-venue.webp', 'Live room', 'Ask about rates', P('contact'))]),
        cta('Book studio time', 'Hourly, daily and project rates.', 'Book a session', P('contact')),
    ]),
    ('Contact', 'contact', [
        hero('music-contact-hero.webp', 'Contact', 'Let us make [some noise.]', 'Bookings, studio time, press and collaborations.'),
        contact('Bookings & enquiries', 'Tell us the date, venue and type of event. We reply within one business day.', 'We can help with', ['Live bookings', 'Studio sessions', 'Press and collaborations']),
    ]),
], site={'cta': ('Book us', 'contact'), 'tagline': 'Live / Studio / Events', 'columns': [('Listen', [('Music', 'music'), ('Events', 'events'), ('Studio', 'studio')]), ('Contact', [('Bookings', 'contact'), ('Press', 'contact')])]})

KITS['photography-visual-arts'] = lambda: kit('photography-visual-arts', 'photography-cuts', {
    'name': 'Photography & Visual Arts', 'industry': 'Photography', 'tagline': 'Portfolios & galleries',
    'description': 'A website for photographers, videographers, artists and galleries: a portfolio that lets the work lead, services and prints, your story and bookings.',
    'cover': 'photo-hero.webp',
    'colors': {'primary': '#c2185b', 'secondary': '#2a6fdb', 'accent': '#f06fa6', 'deep': '#0d0f1c', 'light': '#f5f4f2', 'highlight': '#e8c26a'},
}, [
    ('Home', 'home', [
        hero('photo-hero.webp', 'Photography & visual art', 'Moments, [made lasting.]', 'Photography and art for people, brands and places.', [('Book a shoot', P('contact')), ('View portfolio', P('portfolio'))], home=True),
        strip([('target', 'Portraits', 'Natural portraits for people and teams.'), ('globe', 'Landscapes', 'Places in their best light.'), ('layers', 'Commercial', 'Products, spaces and brands.'), ('brush', 'Fine art', 'Prints and original work.')]),
        gallery('Selected work', [('photo-portfolio-1.webp', 'Landscape', 'View', P('portfolio')), ('photo-portfolio-2.webp', 'Architecture', 'View', P('portfolio')), ('photo-portfolio-3.webp', 'Still life', 'View', P('portfolio')), ('photo-portfolio-4.webp', 'Street', 'View', P('portfolio'))], title='Recent work'),
        media('photo-studio.webp', 'Studio', 'A space made for the shot', 'Describe your studio, your equipment and how a session works.', 'See services', P('services'), True),
        cta_photo('photo-calm.webp', 'Let us create something together', 'Tell us about your idea, date and place.', 'Book a shoot', P('contact')),
    ]),
    ('Portfolio', 'portfolio', [
        hero('photo-gallery-hero.webp', 'Portfolio', 'The [work.]', 'A selection of projects. Replace these with your own, or connect a Lumi gallery.'),
        gallery('Landscape & place', [('photo-portfolio-1.webp', 'Mountains at dusk', 'Enquire about prints', P('contact')), ('photo-portfolio-4.webp', 'City at night', 'Enquire about prints', P('contact'))]),
        gallery('Architecture & still life', [('photo-portfolio-2.webp', 'Blue hour', 'Enquire about prints', P('contact')), ('photo-portfolio-3.webp', 'Flowers', 'Enquire about prints', P('contact'))]),
        cta('Like what you see?', 'Commissions, licensing and prints.', 'Get in touch', P('contact')),
    ]),
    ('Services', 'services', [
        hero('photo-studio.webp', 'Services', 'Shoots, prints [and art.]', 'Choose a service below or ask for something custom.'),
        offers([('target', 'Portrait session', 'People at their best', 'Studio or location portraits for individuals, families and teams.', ['Studio or location', 'Edited images', 'Online gallery', 'Print options'], PRICE, 'Book', P('contact')),
                ('layers', 'Commercial shoot', 'Images that sell', 'Products, interiors and brand imagery.', ['Planning call', 'Half or full day', 'Usage licence', 'Fast delivery'], PRICE, 'Book', P('contact')),
                ('brush', 'Fine-art prints', 'For your walls', 'Museum-quality prints in limited editions.', ['Archival paper', 'Signed and numbered', 'Framing options', 'Shipped with care'], PRICE, 'Enquire', P('contact'))]),
        media('photo-prints.webp', 'Prints', 'Made to last', 'Describe your papers, sizes and editions.', 'Order a print', P('contact')),
        cta('Something else in mind?', 'Events, video and custom projects.', 'Ask us', P('contact')),
    ]),
    ('About', 'about', [
        hero('photo-about-hero.webp', 'About', 'Behind [the lens.]', 'Tell people who you are, how you see and what you love to shoot.', right=True),
        band('How I work', [('people', 'Relaxed sessions'), ('target', 'An eye for detail'), ('globe', 'Natural light first'), ('diamond', 'Careful editing')]),
        media('photo-paint.webp', 'Beyond photography', 'Painting, mixed media and more', 'Share your other creative work here.', 'View portfolio', P('portfolio'), True),
        cta_photo('photo-calm.webp', 'Have an idea?', 'I would love to hear it.', 'Get in touch', P('contact')),
    ]),
    ('Contact', 'contact', [
        hero('photo-contact-hero.webp', 'Contact', 'Let us [talk pictures.]', 'Bookings, prints, licensing and collaborations.'),
        contact('Book or enquire', 'Tell us what you need, where and when. We reply within one business day.', 'What to expect', ['A quick reply', 'A clear quote', 'A plan for the day']),
    ]),
], site={'cta': ('Book a shoot', 'contact'), 'tagline': 'Moments, made lasting', 'columns': [('Work', [('Portfolio', 'portfolio'), ('Services', 'services'), ('Prints', 'services')]), ('Studio', [('About', 'about'), ('Contact', 'contact')])]})

if __name__ == '__main__':
    want = sys.argv[2:] or list(KITS)
    for k in want:
        print(*KITS[k]())
