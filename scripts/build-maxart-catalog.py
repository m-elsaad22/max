#!/usr/bin/env python3
"""Build MAX ART location and service catalogs from the uploaded guides."""

from __future__ import annotations

import json
import re
from pathlib import Path

ROOT = Path("/agent/repos/max")
SAUDI = Path("/home/ubuntu/.cursor/projects/agent-repos-max/uploads/________________________________________________1fd2.md")
GULF = Path("/home/ubuntu/.cursor/projects/agent-repos-max/uploads/_________________________________________________________________________4ef6.md")
SERVICES = Path("/home/ubuntu/.cursor/projects/agent-repos-max/uploads/________________________________________9f69.md")
OUT = ROOT / "plugins/maxart-locations/data"

KNOWN_SLUGS = {
    "دبي": "dubai",
    "أبوظبي": "abu-dhabi",
    "مدينة أبوظبي": "abu-dhabi",
    "العين": "al-ain",
    "الشارقة": "sharjah",
    "مدينة الشارقة": "sharjah",
    "عجمان": "ajman",
    "الفجيرة": "fujairah",
    "رأس الخيمة": "ras-al-khaimah",
    "أم القيوين": "umm-al-quwain",
    "خورفكان": "khor-fakkan",
    "الرياض": "riyadh",
    "مدينة الرياض": "riyadh",
    "جدة": "jeddah",
    "مدينة جدة": "jeddah",
    "مكة": "makkah",
    "مكة المكرمة": "makkah",
    "المدينة": "madinah",
    "المدينة المنورة": "madinah",
    "الدمام": "dammam",
    "الخبر": "al-khobar",
    "الطائف": "taif",
    "تبوك": "tabuk",
    "أبها": "abha",
    "جازان": "jazan",
    "بريدة": "buraidah",
    "ينبع": "yanbu",
    "الدوحة": "doha",
    "الريان": "al-rayyan",
    "الوكرة": "al-wakrah",
    "الخور": "al-khor",
    "لوسيل": "lusail",
    "الشحانية": "al-shahaniya",
    "الشيحانية": "al-shahaniya",
    "المنامة": "manama",
    "المحرق": "muharraq",
    "الرفاع": "riffa",
    "مدينة عيسى": "isa-town",
    "مدينة حمد": "hamad-town",
    "سترة": "sitra",
    "مسقط": "muscat",
    "صلالة": "salalah",
    "صحار": "sohar",
    "نزوى": "nizwa",
    "صور": "sur",
    "بركاء": "barka",
    "عبري": "ibri",
    "مدينة الكويت": "kuwait-city",
    "حولي": "hawalli",
    "السالمية": "salmiya",
    "الفروانية": "farwaniya",
    "الجهراء": "jahra",
    "الأحمدي": "ahmadi",
}

CITY_LEVEL = {
    "المنامة", "المحرق", "الرفاع", "مدينة عيسى", "مدينة حمد", "سترة",
    "مدينة الكويت", "حولي", "السالمية", "الفروانية", "الجهراء", "الأحمدي",
    "الدوحة", "الريان", "الوكرة", "الخور", "لوسيل", "الشحانية", "الشيحانية",
    "خورفكان", "كلباء", "دبا الحصن", "دبا الفجيرة", "الذيد",
}

PERSON_EXACT = {
    "سباك منازل",
    "كهربائي منازل",
    "نجار منازل",
    "معلم دهانات / صباغ شاطر",
    "عاملات نظافة بالساعة",
    "شغالات بالساعة",
    "خادمات بالساعة",
    "عاملات تنظيف بالساعة",
    "خدم",
    "بنشر متنقل",
}

EXTRA_SERVICES = [
    "عاملات تنظيف بالساعة",
    "خدم",
    "استقدام اوغنديات",
    "استقدام اندونسيات",
    "استقدام خدم",
    "استقدام فلبينيات",
    "استقدام كينيات",
    "استقدام إثيوبيات",
    "استقدام سريلانكيات",
    "استقدام بنغلاديشيات",
    "استقدام هنديات",
    "استقدام نيباليات",
    "استقدام عاملات منزلية",
    "مكتب استقدام",
]

TRANS = str.maketrans({
    "أ": "a", "إ": "a", "آ": "a", "ا": "a", "ى": "a",
    "ب": "b", "ت": "t", "ث": "th", "ج": "j", "ح": "h", "خ": "kh",
    "د": "d", "ذ": "dh", "ر": "r", "ز": "z", "س": "s", "ش": "sh",
    "ص": "s", "ض": "d", "ط": "t", "ظ": "z", "ع": "a", "غ": "gh",
    "ف": "f", "ق": "q", "ك": "k", "ل": "l", "م": "m", "ن": "n",
    "ه": "h", "ة": "h", "و": "w", "ؤ": "w", "ي": "y", "ئ": "y",
    "ء": "", "ـ": "",
})


def clean_name(name: str) -> str:
    name = name.replace("**", "").replace("*", "").strip()
    name = name.strip(" :：")
    name = re.sub(r"\s+", " ", name)
    return name


def strip_prefix(name: str) -> str:
    name = clean_name(name)
    for prefix in ("مدينة ", "إمارة ", "منطقة ", "محافظة ", "بلدية ", "ولاية "):
        if name.startswith(prefix) and name not in ("مدينة عيسى", "مدينة حمد", "مدينة الكويت", "مدينة زايد", "مدينة الشمال"):
            return name[len(prefix):].strip()
    return name


def expand_item(item: str) -> list[str]:
    item = clean_name(item)
    if not item:
        return []
    m = re.fullmatch(r"(.+?)\s*\((.+)\)", item)
    if not m:
        if " و" in item and item.startswith("الصناعية "):
            left, right = item.split(" و", 1)
            return [left.strip(), "الصناعية " + right.strip() if not right.strip().startswith("الصناعية") else right.strip()]
        return [item]
    base, inner = m.group(1).strip(), m.group(2).strip()
    if re.fullmatch(r"\d+\s*إلى\s*\d+", inner):
        a, b = [int(x) for x in re.findall(r"\d+", inner)]
        return [f"{base} {n}" for n in range(a, b + 1)]
    if re.fullmatch(r"[\d،,\s]+", inner):
        nums = re.findall(r"\d+", inner)
        return [f"{base} {n}" for n in nums]
    if " و" in inner or "،" in inner:
        parts = re.split(r"\s*و\s*|،", inner)
        out = []
        for part in parts:
            part = part.strip()
            if not part:
                continue
            out.append(part if part.startswith(base) else f"{base} {part}")
        return out or [base]
    # Keep the common search name, and the parenthetical alias as its own page.
    return [base, inner]


def split_list(text: str) -> list[str]:
    text = text.strip().rstrip(".")
    if not text:
        return []
    parts = re.split(r"[،,]", text)
    out: list[str] = []
    for part in parts:
        out.extend(expand_item(part))
    # unique preserve order
    seen = set()
    uniq = []
    for name in out:
        name = clean_name(name)
        if name and name not in seen:
            seen.add(name)
            uniq.append(name)
    return uniq


REGION_SLUGS = {
    "إمارة أبوظبي": "abu-dhabi-emirate",
    "إمارة دبي": "dubai-emirate",
    "إمارة الشارقة": "sharjah-emirate",
    "إمارة عجمان": "ajman-emirate",
    "إمارة رأس الخيمة": "ras-al-khaimah-emirate",
    "إمارة الفجيرة": "fujairah-emirate",
    "إمارة أم القيوين": "umm-al-quwain-emirate",
    "منطقة الرياض": "riyadh-region",
    "منطقة مكة المكرمة": "makkah-region",
    "المنطقة الشرقية": "eastern-region",
    "منطقة المدينة المنورة": "madinah-region",
    "منطقة القصيم": "qassim-region",
    "منطقة عسير": "asir-region",
    "منطقة تبوك": "tabuk-region",
    "منطقة حائل": "hail-region",
    "منطقة جازان": "jazan-region",
    "منطقة نجران": "najran-region",
    "منطقة الباحة": "bahah-region",
    "منطقة الجوف": "jouf-region",
    "منطقة الحدود الشمالية": "northern-borders-region",
    "محافظة مسقط": "muscat-governorate",
    "ولاية مسقط": "muscat",
}


def display_name(name: str) -> str:
    name = clean_name(name)
    aliases = {
        "جازان (جيزان)": "جازان",
        "الافلاج (ليلى)": "الأفلاج",
        "منطقة الظفرة (المنطقة الغربية)": "منطقة الظفرة",
        "الدائر (بني مالك)": "الدائر",
    }
    return aliases.get(name, name)


def slugify(name: str, kind: str = "") -> str:
    name = display_name(name)
    if kind in ("region", "governorate") and name in REGION_SLUGS:
        return REGION_SLUGS[name]
    if kind == "city" and name in KNOWN_SLUGS:
        return KNOWN_SLUGS[name]
    raw = strip_prefix(name)
    if kind == "city" and name.startswith(("مدينة ", "ولاية ")) and raw in KNOWN_SLUGS:
        return KNOWN_SLUGS[raw]
    latin = raw.translate(TRANS)
    latin = latin.lower()
    latin = re.sub(r"[^a-z0-9]+", "-", latin)
    latin = re.sub(r"-+", "-", latin).strip("-")
    return latin or "place"


def node(kind: str, name: str, preferred: str | None = None) -> dict:
    name = display_name(name)
    slug = preferred or slugify(name, kind)
    preferred_slug = bool(
        preferred
        or (kind == "city" and name in KNOWN_SLUGS)
        or (kind in ("region", "governorate") and name in REGION_SLUGS)
        or (kind == "city" and name.startswith(("مدينة ", "ولاية ")) and strip_prefix(name) in KNOWN_SLUGS)
    )
    return {
        "kind": kind,
        "name_ar": name,
        "name_en": name,
        "slug": slug,
        "preferred": preferred_slug,
        "children": [],
    }


def add_child(parent: dict, child: dict) -> dict:
    for existing in parent["children"]:
        if existing["name_ar"] == child["name_ar"] and existing["kind"] == child["kind"]:
            return existing
    parent["children"].append(child)
    return child


def add_places(parent: dict, names: list[str], kind: str) -> None:
    parent_name = strip_prefix(parent.get("name_ar", ""))
    for name in names:
        if strip_prefix(name) == parent_name or name == parent.get("name_ar"):
            continue
        promote = parent.get("kind") in ("region", "governorate") and (name in CITY_LEVEL or strip_prefix(name) in CITY_LEVEL)
        child_kind = "city" if promote else kind
        add_child(parent, node(child_kind, name))


def parse_saudi(text: str) -> list[dict]:
    regions: list[dict] = []
    region = None
    city = None
    for raw in text.splitlines():
        line = raw.rstrip()
        if line.startswith("## "):
            title = re.sub(r"^##\s*\d+\.\s*", "", line).strip()
            region = node("region", title)
            regions.append(region)
            city = None
            continue
        if region is None:
            continue
        m = re.match(r"^\*\s+\*\*(.+?):\*\*\s*(.*)$", line)
        if m:
            title, rest = clean_name(m.group(1)), m.group(2).strip()
            if title == "محافظات أخرى":
                add_places(region, split_list(rest), "governorate")
                city = None
                continue
            kind = "city"
            city = add_child(region, node(kind, title))
            if rest:
                # الأحساء special: rest may start with الهفوف
                add_places(city, split_list(rest), "neighborhood")
            continue
        m = re.match(r"^\s+\*\s+\*(.+?):\*\s*(.*)$", line)
        if m and city is not None:
            area = add_child(city, node("area", m.group(1)))
            add_places(area, split_list(m.group(2)), "neighborhood")
            continue
        m = re.match(r"^\s+\*\s+(.+)$", line)
        if m and city is not None:
            body = m.group(1).strip()
            if body.startswith("الهفوف:") or body.startswith("المبرز:"):
                label, rest = body.split(":", 1)
                sub = add_child(city, node("city", label))
                add_places(sub, split_list(rest), "neighborhood")
            else:
                add_places(city, split_list(body), "neighborhood")
    return regions


def ensure_city(region: dict, name: str) -> dict:
    for child in region["children"]:
        if child["name_ar"] in (name, "مدينة " + name) or strip_prefix(child["name_ar"]) == name:
            return child
    return add_child(region, node("city", name))


def parse_gulf(text: str) -> dict[str, list[dict]]:
    countries: dict[str, list[dict]] = {"AE": [], "QA": [], "OM": [], "BH": [], "KW": []}
    iso = None
    region = None
    city = None
    pending_split = None

    def start_country(code: str) -> None:
        nonlocal iso, region, city, pending_split
        iso = code
        region = None
        city = None
        pending_split = None

    for raw in text.splitlines():
        line = raw.rstrip()
        if line.startswith("# 1."):
            start_country("AE")
            continue
        if line.startswith("# 2."):
            start_country("QA")
            continue
        if line.startswith("# 3."):
            start_country("OM")
            continue
        if line.startswith("# 4."):
            start_country("BH")
            continue
        if line.startswith("# 5."):
            start_country("KW")
            continue
        if iso is None:
            continue
        if line.startswith("## "):
            title = line[3:].strip()
            pending_split = None
            if title == "محافظة شمال وجنوب الشرقية":
                pending_split = "sharqiyah"
                region = None
                city = None
                continue
            if title.startswith("محافظة البريمي"):
                pending_split = "oman-rest"
                region = None
                city = None
                continue
            kind = "region" if iso == "AE" else "governorate"
            region = node(kind, title)
            countries[iso].append(region)
            city = None
            # Main city for emirates whose guide lists neighborhoods directly.
            main = {
                "إمارة دبي": "دبي",
                "إمارة عجمان": "عجمان",
                "إمارة رأس الخيمة": "رأس الخيمة",
                "إمارة الفجيرة": "الفجيرة",
                "إمارة أم القيوين": "أم القيوين",
                "بلدية الدوحة": "الدوحة",
                "بلدية الريان": "الريان",
                "بلدية الوكرة": "الوكرة",
                "بلدية أم صلال": "أم صلال",
                "بلدية الظعاين": "الظعاين",
                "بلدية الخور والذخيرة": "الخور",
                "بلدية الشمال": "مدينة الشمال",
                "بلدية الشيحانية": "الشيحانية",
                "محافظة العاصمة": "المنامة" if iso == "BH" else "مدينة الكويت",
                "محافظة المحرق": "المحرق",
                "المحافظة الشمالية": "مدينة حمد",
                "المحافظة الجنوبية": "الرفاع",
                "محافظة حولي": "حولي",
                "محافظة الفروانية": "الفروانية",
                "محافظة مبارك الكبير": "مبارك الكبير",
                "محافظة الأحمدي": "الأحمدي",
                "محافظة الجهراء": "الجهراء",
            }.get(title)
            if main:
                city = ensure_city(region, main)
            continue

        line = line.lstrip()
        if pending_split == "sharqiyah":
            if line.startswith("* **صور:**"):
                south = node("governorate", "محافظة جنوب الشرقية")
                countries[iso].append(south)
                city = add_child(south, node("city", "صور"))
                add_places(city, split_list(line.split(":**", 1)[1]), "neighborhood")
                continue
            if line.startswith("* **") and "،" in line:
                north = None
                south = None
                for item in countries[iso]:
                    if item["name_ar"] == "محافظة شمال الشرقية":
                        north = item
                    if item["name_ar"] == "محافظة جنوب الشرقية":
                        south = item
                if north is None:
                    north = node("governorate", "محافظة شمال الشرقية")
                    countries[iso].append(north)
                if south is None:
                    south = node("governorate", "محافظة جنوب الشرقية")
                    countries[iso].append(south)
                north_names = {"إبراء", "بدية", "المضيبي", "القابل", "دماء والطائيين", "وادي بني خالد"}
                for name in split_list(line.replace("*", "")):
                    target = north if name in north_names else south
                    add_child(target, node("city", name))
                continue

        if pending_split == "oman-rest":
            m = re.match(r"^\*\s+\*\*(.+?):\*\*\s*(.*)$", line)
            if not m:
                continue
            label, rest = clean_name(m.group(1)), m.group(2)
            mapping = {
                "البريمي": "محافظة البريمي",
                "عبري": "محافظة الظاهرة",
                "مسندم": "محافظة مسندم",
                "الوسطى": "محافظة الوسطى",
            }
            gov_name = mapping.get(label)
            if not gov_name:
                continue
            gov = node("governorate", gov_name)
            countries[iso].append(gov)
            if label in ("مسندم", "الوسطى"):
                add_places(gov, split_list(rest), "city")
            else:
                city_node = add_child(gov, node("city", label))
                # ينقل and ضنك are wilayats listed with عبري neighborhoods.
                names = split_list(rest)
                wilayats = {"ينقل", "ضنك", "محضة", "السنينة"}
                hoods = [n for n in names if n not in wilayats]
                add_places(city_node, hoods, "neighborhood")
                for name in names:
                    if name in wilayats:
                        add_child(gov, node("city", name))
            continue

        if region is None:
            continue

        m = re.match(r"^\*\s+\*\*(.+?)\*\*\s*$", line)
        if m and ":" not in m.group(1):
            add_places(region, split_list(m.group(1)), "city")
            city = None
            continue

        m = re.match(r"^\*\s+\*\*(.+?):\*\*\s*(.*)$", line)
        if m:
            title, rest = clean_name(m.group(1)), m.group(2).strip()
            if title in ("ولايات أخرى",):
                add_places(region, split_list(rest), "city")
                city = None
                continue
            if title in ("المنطقة الشرقية", "المنطقة الوسطى"):
                area = add_child(region, node("area", title))
                add_places(area, split_list(rest), "city")
                city = None
                continue
            city = add_child(region, node("city", title))
            if rest:
                add_places(city, split_list(rest), "neighborhood")
            continue

        m = re.match(r"^\*\s+\*(.+?):\*\s*(.*)$", line)
        if m:
            host = city or region
            area = add_child(host, node("area", m.group(1)))
            add_places(area, split_list(m.group(2)), "neighborhood")
            continue

        if line.startswith("* ") and not line.startswith("* **"):
            body = line[2:].strip()
            # A bare list of wilayats.
            if body.endswith(".**") or (iso == "OM" and "،" in body and ":" not in body and city is None):
                add_places(region, split_list(body.replace("**", "")), "city")
                continue
            host = city or region
            kind = "neighborhood"
            add_places(host, split_list(body), kind)
            continue

        if iso == "OM" and "،" in line and not line.startswith("#") and not line.startswith("*"):
            add_places(region, split_list(line), "city")

    return countries


def add_search_aliases(regions: list[dict]) -> None:
    for region in regions:
        for child in list(region["children"]):
            if child["name_ar"] == "جازان":
                add_child(region, node("city", "جيزان"))
            if child["name_ar"] == "الأفلاج":
                add_child(region, node("city", "ليلى"))
            if child["name_ar"] == "الدائر":
                add_child(region, node("governorate", "بني مالك"))


def uniquify(countries: dict[str, list[dict]]) -> None:
    used: set[str] = set()

    def reserve(item: dict) -> None:
        if item.get("preferred") and item["slug"] not in used:
            used.add(item["slug"])
            item["_reserved"] = True
        for child in item["children"]:
            reserve(child)

    def walk(item: dict, parent_slug: str) -> None:
        base = item["slug"]
        slug = base
        if item.get("_reserved"):
            slug = base
        elif slug in used or not item.get("preferred"):
            slug = f"{parent_slug}-{base}" if parent_slug else base
            n = 2
            candidate = slug
            while candidate in used:
                candidate = f"{slug}-{n}"
                n += 1
            slug = candidate
            used.add(slug)
        else:
            used.add(slug)
        item["slug"] = slug
        item["name_en"] = slug.replace("-", " ").title()
        item.pop("preferred", None)
        item.pop("_reserved", None)
        for child in item["children"]:
            walk(child, slug)

    for iso, regions in countries.items():
        country_slug = {
            "AE": "uae", "SA": "saudi-arabia", "QA": "qatar", "BH": "bahrain", "OM": "oman", "KW": "kuwait",
        }[iso]
        used.add(country_slug)
        for region in regions:
            reserve(region)
        for region in regions:
            walk(region, country_slug)


def count_nodes(items: list[dict]) -> int:
    total = 0
    for item in items:
        total += 1 + count_nodes(item["children"])
    return total


def php_export(value) -> str:
    if isinstance(value, dict):
        parts = []
        for key, item in value.items():
            parts.append(f"{php_export(key)} => {php_export(item)}")
        return "array(" + ", ".join(parts) + ")"
    if isinstance(value, list):
        return "array(" + ", ".join(php_export(item) for item in value) + ")"
    if isinstance(value, bool):
        return "true" if value else "false"
    if isinstance(value, int):
        return str(value)
    text = str(value).replace("\\", "\\\\").replace("'", "\\'")
    return f"'{text}'"


def parse_services(text: str) -> list[dict]:
    names: list[str] = []
    for raw in text.splitlines():
        line = raw.strip()
        if line.startswith("* "):
            names.append(clean_name(line[2:]))
    for extra in EXTRA_SERVICES:
        if extra not in names:
            names.append(extra)
    # unique
    seen = set()
    out = []
    for name in names:
        if name in seen:
            continue
        seen.add(name)
        kind = "person" if name in PERSON_EXACT or name.startswith("عاملات ") or name.startswith("شغالات") or name.startswith("خادمات") else "company"
        if name == "خدم":
            kind = "person"
        out.append({
            "name_ar": name,
            "slug": slugify(name),
            "kind": kind,
        })
    # unique slugs
    used = set()
    for item in out:
        slug = item["slug"]
        n = 2
        candidate = slug
        while candidate in used:
            candidate = f"{slug}-{n}"
            n += 1
        used.add(candidate)
        item["slug"] = candidate
    return out


def main() -> None:
    saudi = parse_saudi(SAUDI.read_text())
    add_search_aliases(saudi)
    gulf = parse_gulf(GULF.read_text())
    catalog = {
        "AE": gulf["AE"],
        "SA": saudi,
        "QA": gulf["QA"],
        "OM": gulf["OM"],
        "BH": gulf["BH"],
        "KW": gulf["KW"],
    }
    uniquify(catalog)
    services = parse_services(SERVICES.read_text())
    OUT.mkdir(parents=True, exist_ok=True)
    loc_php = "<?php\ndefined( 'ABSPATH' ) || exit;\nreturn " + php_export(catalog) + ";\n"
    svc_php = "<?php\ndefined( 'ABSPATH' ) || exit;\nreturn " + php_export(services) + ";\n"
    (OUT / "catalog-locations.php").write_text(loc_php)
    (OUT / "catalog-services.php").write_text(svc_php)
    summary = {iso: count_nodes(items) for iso, items in catalog.items()}
    summary["services"] = len(services)
    summary["person"] = sum(1 for s in services if s["kind"] == "person")
    print(json.dumps(summary, ensure_ascii=False, indent=2))
    # Print a few samples for review.
    for iso in catalog:
        print(iso, catalog[iso][0]["name_ar"], catalog[iso][0]["slug"], "children", len(catalog[iso][0]["children"]))


if __name__ == "__main__":
    main()
