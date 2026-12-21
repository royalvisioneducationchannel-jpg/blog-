# Image datasets for Impetigo (and bundled facial infections) and Facial Skin Cancer (BCC, SCC, AK, melanoma)

Scope: datasets for impetigo, herpes labialis/simplex, cellulitis, and facial skin cancer (BCC, SCC, actinic keratosis, melanoma), for a smartphone face-screening FYP (MobileNetV3/Flutter, educational, non-commercial, Pakistan).

Method note: on 21 Dec 2026, data.mendeley.com, huggingface.co, kaggle.com, api.isic-archive.com and aimi.stanford.edu were blocked from this research session. So several counts below were computed directly from metadata files that could be reached:
- PAD-UFES-20 `metadata.csv`, from a GitHub mirror. Its git blob SHA `c218863331a738cf3222930bfc29aea37226e194` is the same in more than 10 independent repos, which strongly suggests it is the unmodified original.
- Fitzpatrick17k `fitzpatrick17k.csv`, from the official GitHub repo.
- SCIN `scin_cases.csv` and `scin_labels.csv`, from the official Google Cloud bucket.

Kaggle per-class counts come from secondary GitHub READMEs, and each one is flagged as such.

## Q1. PAD-UFES-20: smartphone skin-cancer images with face-region metadata (the best match for a phone app)

### Takeaway
PAD-UFES-20 is the only open dataset found that has all of these at once: **smartphone clinical photos** of BCC, SCC, AK, melanoma, nevus and seborrheic keratosis, **plus body-region metadata** (FACE/NOSE/EAR/LIP/SCALP/NECK). Filtering to FACE+NOSE+EAR+LIP leaves **824 of 2,298 images**. Most of these are BCC (429) and AK (177). Melanoma is almost absent on the face (7 images).

### Cited Findings
- Title and nature: "PAD-UFES-20: a skin lesion dataset composed of patient data and clinical images collected from smartphones". Official download is on Mendeley Data at https://data.mendeley.com/datasets/zr7vgbcyr2/1 (DOI 10.17632/zr7vgbcyr2.1). The paper is published in Data in Brief (Oct 2020), with a PMC full text — [Mendeley Data](https://data.mendeley.com/datasets/zr7vgbcyr2/1); [PMC7479321](https://pmc.ncbi.nlm.nih.gov/articles/PMC7479321); [arXiv 2007.00478](https://arxiv.org/abs/2007.00478v1); [DOAJ record, Data in Brief Oct 2020](https://doaj.org/article/b650cf09a829479f91fabb51a7a048eb)
- The metadata is a CSV with one row per image (lesion). It has 26 columns: `patient_id, lesion_id, smoke, drink, background_father, background_mother, age, pesticide, gender, skin_cancer_history, cancer_history, has_piped_water, has_sewage_system, fitspatrick, region, diameter_1, diameter_2, diagnostic, itch, grew, hurt, changed, bleed, elevation, img_id, biopsed`. Image files are **PNG** (e.g., `PAT_46_881_939.png`) — [metadata.csv mirror (identical blob in many repos)](https://raw.githubusercontent.com/AnshulPundhir/VisualMetaGuidedSkinLesionClassification/main/PAD-UFES-20/metadata.csv)
- **Counts I computed from metadata.csv** (same source):
  - Totals: 2,298 images, 1,641 lesions, 1,373 patients.
  - Labels (6 classes, exact codes): BCC 845, ACK 730, NEV 244, SEK 235, SCC 192, MEL 52.
  - `region` values: FACE 570, FOREARM 392, CHEST 280, BACK 248, ARM 192, NOSE 158, HAND 126, NECK 93, THIGH 73, EAR 73, ABDOMEN 36, LIP 23, SCALP 18, FOOT 16.
  - **Face-region images (FACE+NOSE+EAR+LIP) per diagnosis:**
    - BCC 429 (FACE 260, NOSE 123, EAR 36, LIP 10)
    - ACK 177 (FACE 139, NOSE 23, EAR 11, LIP 4)
    - SEK 110 (FACE 99, NOSE 3, EAR 8)
    - SCC 57 (FACE 29, NOSE 9, EAR 13, LIP 6)
    - NEV 44 (FACE 38, EAR 3, LIP 3)
    - MEL 7 (FACE 5, EAR 2)
    - Total = **824 face-region images**.
  - Including SCALP and NECK (head+neck): BCC 477, ACK 199, SEK 120, SCC 68, NEV 61, MEL 10.
  - **Biopsy status (`biopsed`):** BCC 845/845, SCC 192/192 and MEL 52/52 are all biopsied. ACK is 178/730, NEV 60/244 and SEK 15/235. Overall 1,342/2,298 (58.4%) are biopsied, and 561 of the 824 face-region images are biopsied. — [metadata.csv mirror](https://raw.githubusercontent.com/AnshulPundhir/VisualMetaGuidedSkinLesionClassification/main/PAD-UFES-20/metadata.csv)
  - **Fitzpatrick (`fitspatrick`):** blank 804, FST2 876, FST3 392, FST1 153, FST4 62, FST5 10, FST6 1. Very few dark-skin images. — same source
  - Many patients have Pomeranian/German/Italian ancestry in the `background_father/mother` columns, e.g., "POMERANIA" and "GERMANY" rows — same source
- The data was collected in Espírito Santo, Brazil — [search summary of PMC/arXiv paper](https://ar5iv.arxiv.org/html/2007.00478)
- A Hugging Face mirror with pre-made splits exists: `croyer/Pad-UFES-20-split` — [Hugging Face](https://huggingface.co/datasets/croyer/Pad-UFES-20-split/discussions)

### Inferences
- For a facial screening app, PAD-UFES-20 face-region images give a realistic **"suspicious lesion / possible skin cancer" class**, with roughly 430 BCC, 177 AK, 57 SCC and 7 melanoma images. These are smartphone, close-up, non-dermoscopic photos, which is the same domain as the app's camera.
- The images are **lesion close-ups, not full-face selfies**. The app will need a crop/zoom step, or a guidance UI telling users to photograph the lesion up close.
- The 7 facial melanomas are too few for a separate melanoma class. A realistic grouping is "skin cancer / pre-cancer (BCC+SCC+AK+MEL)" vs. benign lesions (NEV+SEK).
- Split by `patient_id`, not by image, because there are multiple images per lesion and patient (2,298 images, 1,641 lesions). Otherwise test results will be inflated by leakage.
- Labels: BCC/SCC/MEL are 100% histopathology-confirmed. Most ACK/NEV/SEK are clinical diagnoses (for example, only 178/730 ACK were biopsied).
- License: the Mendeley page could not be opened (blocked host). PAD-UFES-20 is widely reported as CC BY 4.0, but **verify on the Mendeley page** before relying on that.
- Skin-tone bias: almost all images with a recorded FST are FST I–III. This is a poor match for Pakistani users, who are mostly FST III–V.

### Gaps
- License text and image resolution could not be confirmed: Mendeley was blocked. The images are reported as variable-size smartphone captures.
- 804 rows have no Fitzpatrick value, so the skin-tone distribution is incomplete.

## Q2. Impetigo and bundled facial infections (herpes simplex/labialis, cellulitis): available datasets and realistic facial counts

### Takeaway
No public dataset was found that is purpose-built around **facial** impetigo. Every source is small, multi-site, or mixed:
- SCIN: 69 cases / 136 images with impetigo as the top dermatologist label, but only 12 cases self-reported as head/neck.
- Kaggle "skin-disease-dataset" (subirbiswas19): about 80 impetigo training images.
- DermNet (Kaggle): one merged "Cellulitis Impetigo and other Bacterial Infections" folder of 288 train + 73 test images.
- Fitzpatrick17k has **no impetigo class**.

Realistically, a facial impetigo class would have well under 200 images and would need manual face filtering.

### Cited Findings

**SCIN (Google, Skin Condition Image Network)**
- 5,000+ crowdsourced contributions (10,000+ images) from US Google Search users. Ads were shown on mobile devices. Each case has dermatologist condition labels, eFST and eMST labels, and self-reported demographics. Data is in GCS bucket `dx-scin-public-data`. License is the custom "SCIN Data Use License". Paper: JAMA Netw Open 2024, DOI 10.1001/jamanetworkopen.2024.46615 — [SCIN GitHub README](https://github.com/google-research-datasets/scin); [DOI](https://doi.org/10.1001/jamanetworkopen.2024.46615)
- Known issues: 15 duplicate images, 48 gradable cases without a label, and 1 missing image — [SCIN README](https://github.com/google-research-datasets/scin)
- **Counts I computed** from `scin_labels.csv` and `scin_cases.csv` (5,033 cases), downloaded from https://storage.googleapis.com/dx-scin-public-data/dataset/:
  - **Impetigo:** in the differential of 121 cases; top-weighted label in 69 cases (136 images); 12 of those 69 have `body_parts_head_or_neck = YES`.
  - **Herpes Simplex:** in the differential of 141 cases.
  - **Herpes Zoster:** in 142 cases; top label in 68 (130 images); 7 head/neck.
  - Herpes (simplex+zoster) top label: 123 cases; 12 head/neck.
  - **Cellulitis:** in 39–40 cases; top label in 17 (41 images); 2 head/neck.
  - "Secondary impetiginization": 2 cases.
  - Skin cancer is nearly absent: BCC top label in 6 cases (1 head/neck); Actinic Keratosis top in 13 (7 head/neck); Melanoma top in 1; no SCC label.
  - For comparison: Acne top label in 63 cases (33 head/neck); Rosacea top in 29 (19 head/neck).
  - Source files: [scin_labels.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_labels.csv); [scin_cases.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv)
- The body-site field is a coarse self-reported `body_parts_head_or_neck`; there is no face-specific flag — [scin_cases.csv header](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv)

**Kaggle "Skin diseases image dataset" (8 classes: bacterial/fungal/parasitic/viral), uploader subirbiswas19**
- The exact class folder labels are BA-cellulitis, BA-impetigo, FU-athlete-foot, FU-nail-fungus, FU-ringworm, PA-cutaneous-larva-migrans, VI-chickenpox, VI-shingles. The same 8 labels appear in Roboflow re-uploads ("Penyakit Kulit", CC BY 4.0, and "skin disease datasaet") — [Roboflow Penyakit Kulit](https://universe.roboflow.com/workspace-nlrgo/penyakit-kulit-hpxns); [Roboflow skin disease datasaet](https://universe.roboflow.com/md-ripon-al-mamun/skin-disease-datasaet)
- One GitHub project using this dataset reports 924 original training samples, including **BA-impetigo 80**, BA-cellulitis 135, FU-athlete-foot 124, PA-cutaneous-larva-migrans 100, VI-chickenpox 136 and VI-shingles 130 — [GauravPatil2515 README](https://github.com/GauravPatil2515/Skin-Disease-Classification-System-) (secondary source)
- Kaggle URL (not opened, kaggle.com blocked): https://www.kaggle.com/datasets/subirbiswas19/skin-disease-dataset

**DermNet (Kaggle, shubhamgoel27/dermnet), 23 classes**
- 19,500 images, split 15,500 train / 4,000 test. Per-class train/test counts:
  - "Cellulitis Impetigo and other Bacterial Infections": **288 / 73**
  - "Herpes HPV and other STDs Photos": **405 / 102**
  - "Actinic Keratosis Basal Cell Carcinoma and other Malignant Lesions": **1149 / 288**
  - "Acne and Rosacea Photos": 840 / 312
  - [tararonis README](https://github.com/tararonis/medical_Image_analysis) (secondary); test-split counts matching these appear in [dafarouk data dictionary](https://github.com/dafarouk/DermNet-Skin-Disease-Classification)
- Images vary in resolution, lighting and background — [dafarouk data dictionary](https://github.com/dafarouk/DermNet-Skin-Disease-Classification)
- Mirrors exist on Hugging Face (HemanthKumarK/dermnet, WahajRaza/Dermnet) and Roboflow (class-l9lh0/dermnet) — [HF HemanthKumarK](https://huggingface.co/datasets/HemanthKumarK/dermnet/viewer/default/train?p=30); [HF WahajRaza](https://huggingface.co/datasets/WahajRaza/Dermnet); [Roboflow](https://universe.roboflow.com/class-l9lh0/dermnet/dataset/5)
- DermNet NZ's own bacterial infection image catalogue: [DermNet NZ](https://dermnetnz.org/image-catalogue/bacterial-skin-infection-images)

**Fitzpatrick17k**
- 16,577 clinical atlas images (DermaAmin, Atlas Dermatologico), 114 conditions, at least 53 images per condition. Annotations are released under **CC BY-NC-SA 3.0**. Images must be fetched from the `url` column (some links are broken) or requested via a Google form — [Fitzpatrick17k README](https://github.com/mattgroh/fitzpatrick17k)
- **Counts I computed** from `fitzpatrick17k.csv`:
  - No impetigo, herpes simplex or cellulitis labels. Related labels present: folliculitis 342, acne vulgaris 335, acne 183, rosacea 102.
  - Skin-cancer-related labels:
    - BCC 468; BCC morpheiform 62; solid cystic BCC 66
    - SCC 581
    - actinic keratosis 175; porokeratosis actinic 183
    - melanoma 261; malignant melanoma 111; superficial spreading melanoma 118; lentigo maligna 83
    - kaposi sarcoma 156
  - Columns are md5hash, fitzpatrick_scale, fitzpatrick_centaur, label, nine/three_partition_label, qc, url, url_alphanum. **There is no body-site column.**
  - [fitzpatrick17k.csv](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv)

**Other candidates surfaced but not verified**
- Roboflow "Impetigo" project (cd6699/impetigo-m87df) — [Roboflow](https://universe.roboflow.com/cd6699/impetigo-m87df/dataset/)
- Mendeley "Multi-Class Viral Skin Lesion Dataset (MCVSLD)" — [Mendeley](https://data.mendeley.com/datasets/dfztdtfsxz)
- Mendeley "SkinDiseaseBD" (Bangladesh) — [Mendeley](https://data.mendeley.com/datasets/9ggd3shdr7/1)
- Mendeley "32 Curated Categories of Skin Disease Images" — [Mendeley](https://data.mendeley.com/datasets/pgd42j3h5c)
- Contents, classes and counts of these four were not checked (Mendeley blocked).

### Inferences
- Impetigo is the weakest class in the whole project. The realistic pool is:
  - SCIN: about 136 images, labelled by dermatologists from photos, smartphone-style, US population.
  - Kaggle 8-class set: about 80 training images, web-scraped. Labeller expertise and source are not documented, so treat these as non-expert/unverified labels.
  - DermNet bacterial folder: 361 images in total, but cellulitis and other bacterial infections are mixed in, so impetigo has to be hand-picked.
  - After face filtering, expect **only tens to low hundreds** of facial impetigo images.
- The DermNet merged class cannot be used as an "impetigo" label without manual relabelling. The same applies to the herpes folder, which also contains HPV/STD genital images that are unsuitable for a face app.
- Consider folding impetigo into a broader **"facial bacterial/viral infection (impetigo/herpes labialis)"** class. Another option is to drop it and show educational content only.
- None of these impetigo images are culture- or PCR-confirmed. SCIN labels are image-based dermatologist differentials; the Kaggle/DermNet folders are atlas or web labels.

### Gaps
- Exact Kaggle licenses and test-split sizes for subirbiswas19 and shubhamgoel27/dermnet could not be checked (kaggle.com blocked). DermNet NZ images are copyrighted by DermNet, and whether the Kaggle redistribution is licensed is unverified.
- No source gives a count of *facial* impetigo images in any Kaggle/DermNet set. Manual inspection is required.
- SCIN images per case vary (1–3), and image resolution was not checked.

## Q3. Other skin-cancer datasets: ISIC Archive, HAM10000, MILK10k, DDI, MED-NODE, Derm7pt, Kaggle "Malignant vs Benign"

### Takeaway
Most large skin-cancer datasets are **dermoscopic** (ISIC challenges, HAM10000, SIIM-ISIC 2020), which is a domain mismatch for a phone app. The useful clinical (non-dermoscopic) alternatives are:
- **MILK10k**: 5,240 lesions with paired clinical close-up and dermoscopic images, ~96% histopathology, CC-BY-NC, includes BCC 2,017 / SCC-KA 379 / AK-IEC 242 training lesions, has anatomic-site metadata.
- **DDI**: 656 pathology-confirmed clinical images across FST I–VI, by request.
- **MED-NODE**: 170 non-dermoscopic melanoma/nevus images.
- **Derm7pt**: clinical + dermoscopic pairs, registration required.

### Cited Findings
- **MILK10k (ISIC)**
  - 10,480 images = paired clinical close-up and dermatoscopic images for 5,240 lesions from 5 centres.
  - 95.7% biopsied or excised, with histopathology as the gold standard.
  - 48 ISIC-designated diagnoses grouped into 11 categories. Training-set lesions: BCC 2,017; SCC/keratoacanthoma 379; actinic keratosis/intraepidermal carcinoma 242.
  - Metadata includes anatomic site.
  - CC-BY-NC.
  - Benchmark test set of 479 lesions; sources disagree on its image count (958 vs 948).
  - Sources: [PubMed 40701400](https://pubmed.ncbi.nlm.nih.gov/40701400/); [ISIC DOI page](https://api.isic-archive.com/doi/milk10k/); [MILK10k challenge](https://challenge.isic-archive.com/landing/milk10k/); [Practical Dermatology news](https://practicaldermatology.com/news/multimodal-dataset-enhances-ai-detection-of-skin-lesions/2475786/)
- **SIIM-ISIC 2020:** 33,126 **dermoscopic** training images from over 2,000 patients, CC BY-NC 4.0 — [ISIC 2020 DOI 10.34970/2020-DS01](https://doi.org/10.34970/2020-DS01)
- **HAM10000:**
  - Metadata columns are `lesion_id, image_id, dx, dx_type, age, sex, localization`. `localization` includes values like `scalp` (example row: HAM_0000118, ISIC_0027419, bkl, histo, 80, male, scalp) — [karurb92 README](https://github.com/karurb92/ldam_str_bn)
  - The images are dermoscopic: HAM10000 is the ISIC 2018 dermoscopic set, as indicated by the ISIC_ image IDs.
- **DDI (Stanford Diverse Dermatology Images):**
  - 656 images from 570 patients, retrospectively selected from pathology reports at Stanford clinics (2010–2020).
  - Pathologically confirmed.
  - FST I–II: 208 (159 benign / 49 malignant); FST III–IV: 241 (167/74); FST V–VI: 207 (159/48).
  - Science Advances 2022, DOI 10.1126/sciadv.abq6147. Dataset DOI 10.71718/kqee-3z39 via Stanford AIMI.
  - Sources: [PMC9374341](https://pmc.ncbi.nlm.nih.gov/articles/PMC9374341); [PubMed 35960806](https://pubmed.ncbi.nlm.nih.gov/35960806/); [Stanford AIMI DDI page](https://aimi.stanford.edu/datasets/ddi-diverse-dermatology-images)
- **MED-NODE:**
  - 70 melanoma + 100 naevus **non-dermoscopic** images from the UMCG Dermatology archive (Groningen).
  - Image sizes range from 201×257 to 3177×1333 px.
  - Download from cs.rug.nl/~imaging/databases/melanoma_naevi.
  - Paper: Giotis et al., Expert Systems with Applications 42 (2015) 6578–6585.
  - Sources: [Groningen page](https://www.cs.rug.nl/~imaging/databases/melanoma_naevi); [Papers with Code](https://astro.paperswithcode.com/dataset/med-node)
- **Derm7pt:** images and metadata (7-point criteria, diagnosis) are downloaded from http://derm.cs.sfu.ca, not from the GitHub repo. Loaded via `meta/meta.csv` — [derm7pt README](https://github.com/jeremykawahara/derm7pt)
- **Kaggle "Skin Cancer: Malignant vs. Benign" (fanconic):** search found no authoritative description of its count or license. It is commonly described as ISIC-derived (dermoscopic) — [search result, gts.ai mirror](https://gts.ai/dataset-download/skin-cancer-isic-images/) (weak source)

### Inferences
- **Why dermoscopy is a domain mismatch.** Dermoscopic images are taken through a dermatoscope: magnified, polarized or contact-plate, illuminated, with a fixed field of view that removes surface glare and shows sub-surface pigment structure. Phone photos are unmagnified, have variable lighting and blur, include surrounding skin and facial context, and have no contact plate. A model trained on dermoscopy learns features (pigment network, vessels under polarization) that do not appear in phone photos, so expect a large accuracy drop. This is why PAD-UFES-20 (smartphone), MILK10k (clinical close-up half only), DDI, MED-NODE (non-dermoscopic) and the Derm7pt clinical images are preferred.
  - This is general domain knowledge supported by the existence and stated purpose of PAD-UFES-20 and MED-NODE ("non-dermoscopic").
- **MILK10k** is likely the biggest clinical close-up source for BCC, SCC and AK. Filter the clinical-close-up images by the anatomic site value "head/neck" to approximate face.
  - Note that ISIC's "head/neck" category does not separate face from scalp or neck.
- **HAM10000**'s `localization` = face/scalp/ear/neck allows filtering, but the images are dermoscopic. Use them at most for pre-training, not for the final phone-domain classifier.
- **DDI** is the only option here with balanced dark-skin coverage (FST V–VI = 207 images). It is the most useful for **testing fairness** on darker skin, which matters for Pakistan. It is small and not face-specific.
- **Labeller expertise:**
  - Histopathology-confirmed: PAD-UFES-20 BCC/SCC/MEL; MILK10k (95.7%); DDI (all); HAM10000 rows with dx_type=histo.
  - Clinical or atlas labels: PAD-UFES-20 ACK/NEV/SEK mostly; Fitzpatrick17k; DermNet.
  - Image-based dermatologist differential: SCIN.
  - Unknown/web: Kaggle 8-class infection set.

### Gaps
- Head/neck or face counts for MILK10k clinical close-ups and for the wider ISIC Archive could not be computed, because api.isic-archive.com was blocked. Use the ISIC API/gallery filter `image_type: clinical: close-up` plus `anatom_site_general: head/neck` to count.
- HAM10000 per-class face/ear/scalp counts were not computed: the official metadata file could not be reached, and the one mirror found lacked the localization column. The HAM10000 license (widely reported as CC BY-NC 4.0 on Harvard Dataverse, doi:10.7910/DVN/DBW86T) was not verified in this session.
- DDI access terms could not be checked directly (AIMI page blocked). It is generally a registration/data-use agreement via Stanford AIMI; verify.
- Derm7pt case count, body-location field and license were not verified (derm.cs.sfu.ca not fetched).
- MED-NODE license terms were not stated in the sources found.
- Dermofit (Edinburgh, paid licence) and SKINL2 were not researched in this session, for lack of tool budget.
