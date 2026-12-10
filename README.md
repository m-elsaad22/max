# ماكس آرت — max-art-ae.com

مستودع ربط Cursor بموقع [شركة ماكس آرت](https://max-art-ae.com) عبر واجهة ووردبريس وكلمة مرور التطبيقات.

كلمة المرور **لا تُحفظ في Git**. ضعها محلياً في ملف `.env` (انظر `.env.example`).

## حالة الاتصال

تم التحقق من الاتصال بحساب المسؤول `mahmoud` عبر WordPress REST وWPVibe (اسم كلمة مرور التطبيقات: `cursor`):

| البند | القيمة |
| --- | --- |
| الموقع | https://max-art-ae.com |
| ووردبريس | 7.1.5 / PHP 8.3.37 |
| القالب النشط | KAYAN Theme `kayan-theme` 1.4.35 |
| إضافة الربط | WPVibe 1.25.0 |
| مقالات | 357 |
| صفحات | 7 |
| خدمات CPT | 10 |

لقطة أوفى في [`site/inventory.json`](site/inventory.json).

## الاستخدام

```bash
cp .env.example .env
# حرّر .env وضع كلمة مرور التطبيقات في WP_APP_PASSWORD

python3 scripts/wp_connect.py status
python3 scripts/wp_connect.py get /wp/v2/pages
python3 scripts/wp_connect.py cli 'plugin list --status=active'
```

نقاط النهاية:

- REST: `https://max-art-ae.com/wp-json/`
- WPVibe: `https://max-art-ae.com/wp-json/wpvibe/v1/`
- MCP: `https://max-art-ae.com/wp-json/mcp/mcp-adapter-default-server`

القالب المصدري: [m-elsaad22/Kayan-Theme](https://github.com/m-elsaad22/Kayan-Theme).

## إصلاح noindex

تم فحص Rank Math وإعادة فهرسة المقالات المنشورة التي كانت `noindex` (مع إزالة canonical الخارجي). التقرير: [`site/NOINDEX_FIX.md`](site/NOINDEX_FIX.md). لإعادة التشغيل:

```bash
python3 scripts/fix_noindex_articles.py
```
