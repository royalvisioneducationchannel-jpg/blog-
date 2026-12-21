# Verification of Kaggle-hosted skin-condition datasets (live check, 21 Dec 2026)

**Method.** kaggle.com was reachable in this session. Kaggle's public API endpoints answered **without authentication**: `https://www.kaggle.com/api/v1/datasets/view/{owner}/{slug}`, `.../datasets/metadata/{owner}/{slug}` and `.../datasets/list/{owner}/{slug}` (the full file listing, paged). For every dataset below I downloaded the **complete file listing** (not the images) and counted files per folder and per extension with a script. So per-class counts are **file counts in the current version**. They are not de-duplicated, and they say nothing about image content (for example face vs. body). "VERIFIED" means read from the live Kaggle API on 21 Dec 2026. The dataset search used `https://www.kaggle.com/api/v1/datasets/list?search=…`. Sizes are the API `totalBytes` (uncompressed dataset size). "Last updated" is the API `lastUpdated` field.

## Q1. DermNet (shubhamgoel27/dermnet): URL, counts, format, licence, provenance

### Takeaway
VERIFIED: 19,559 JPEGs in 23 folders, split train/test. The licence shown is **CC BY-NC-ND 4.0** (earlier notes had this as unknown). The images are scraped from dermnet.com. Acne and rosacea, and psoriasis and lichen planus, are merged folders. There is **no seborrheic dermatitis, melasma, vitiligo or impetigo folder**. Those conditions appear only inside broader folders, and can be identified only by their DermNet file names.

### Cited Findings
- URL/slug `shubhamgoel27/dermnet`; title "Dermnet"; subtitle "Image data for 23 categories of skin diseases"; owner Shubham Goel. VERIFIED. [Kaggle](https://www.kaggle.com/datasets/shubhamgoel27/dermnet); [API view](https://www.kaggle.com/api/v1/datasets/view/shubhamgoel27/dermnet)
- Licence shown: **Attribution-NonCommercial-NoDerivatives 4.0 International (CC BY-NC-ND 4.0)**. VERIFIED. [API view](https://www.kaggle.com/api/v1/datasets/view/shubhamgoel27/dermnet)
- Provenance as stated: images "taken from http://www.dermnet.com/dermatology-pictures-skin-disease-pictures"; "taken from the public portal Dermnet". The metadata "sources" field says `https://dermnetnz.org/`. VERIFIED (the card mentions both dermnet.com and dermnetnz.org). [API metadata](https://www.kaggle.com/api/v1/datasets/metadata/shubhamgoel27/dermnet)
- Format: card says "JPEG format … 3 channels, RGB … resolutions vary". The file listing has **19,559 files, all .jpg**. VERIFIED. [API list](https://www.kaggle.com/api/v1/datasets/list/shubhamgoel27/dermnet)
- Total: 19,559 images. Train 15,557 / test 4,002 (the card says "around 19,500 … approximately 15,500" train). VERIFIED by file listing.
- Last updated 2020-06-24; version 1; totalBytes 1,850,517,236 (about 1.85 GB); 41,682 downloads; expected update frequency "annually" (it has not been updated). VERIFIED. [API view](https://www.kaggle.com/api/v1/datasets/view/shubhamgoel27/dermnet)
- Per-class file counts for the requested folders (train / test = total). VERIFIED from the full file listing:
  - Acne and Rosacea Photos: 840 / 312 = 1,152
  - Atopic Dermatitis Photos: 489 / 123 = 612
  - Eczema Photos: 1,235 / 309 = 1,544
  - Poison Ivy Photos and other Contact Dermatitis: 260 / 65 = 325
  - Psoriasis pictures Lichen Planus and related diseases: 1,405 / 352 = 1,757
  - Cellulitis Impetigo and other Bacterial Infections: 288 / 73 = 361
  - Actinic Keratosis Basal Cell Carcinoma and other Malignant Lesions: 1,149 / 288 = 1,437
  - Light Diseases and Disorders of Pigmentation: 568 / 143 = 711
  - Melanoma Skin Cancer Nevi and Moles: 463 / 116 = 579
  - Other folders (train/test): Bullous Disease 448/113; Exanthems and Drug Eruptions 404/101; Hair Loss Alopecia 239/60; Herpes HPV and other STDs 405/102; Lupus and other Connective Tissue diseases 420/105; Nail Fungus 1,040/261; Scabies Lyme Disease and other Infestations and Bites 431/108; Seborrheic Keratoses and other Benign Tumors 1,371/343; Systemic Disease 606/152; Tinea Ringworm Candidiasis and other Fungal Infections 1,300/325; Urticaria Hives 212/53; Vascular Tumors 482/121; Vasculitis 416/105; Warts Molluscum and other Viral Infections 1,086/272. — [API list](https://www.kaggle.com/api/v1/datasets/list/shubhamgoel27/dermnet)
- These numbers **confirm** the earlier snippet-derived counts in dermatitis_psoriasis.md (AD 489/123, Eczema 1,235/309, Poison Ivy 260/65, Psoriasis 1,405/352), impetigo_skin_cancer.md (Cellulitis Impetigo 288/73) and melasma_vitiligo.md (Pigmentation test 143).
- Sub-conditions found by matching keywords in DermNet's original file names (my count of file names, not of image content):
  - Light Diseases/Pigmentation folder: 35 files with "melasma" and 52 with "vitiligo" in the name. Other names in this folder include sun damage, phototoxic reactions, lentigo and porphyria.
  - Acne and Rosacea folder: 268 file names contain "rosacea", 482 "acne", 171 "perioral" (perioral dermatitis) and 10 "rhinophyma".
  - Seborrheic dermatitis files (e.g. `08SebDermLids030104.jpg`, `08SebDermChest010106.jpg`) are filed under **Psoriasis pictures Lichen Planus and related diseases**: 118 file names match "SebDerm". Some are body sites (chest, presternal).
  - Cellulitis Impetigo folder: 72 file names contain "impetigo".
  - Source for all of the above: [API list](https://www.kaggle.com/api/v1/datasets/list/shubhamgoel27/dermnet)
- A third-party audit dataset (Kaggle, 14 Dec 2026, CC BY-NC 4.0, no images) reports these duplicate findings:
  - The 19,559 files are 17,383 distinct pictures.
  - 822 of 4,002 test images (20.5%) are also in train, 545 of them byte-identical.
  - In Acne and Rosacea, 87.8% of test files are also in train.
  - 492 pictures appear in two or more folders, including 16 shared between Acne and Rosacea and the Pigmentation folder.
  - The audit's own pipeline produced these figures. I did not re-run it, so treat them as REPORTED, not VERIFIED by me. — [rajandasguptaml/dermnet-copies-shared-pictures-and-grouped-folds](https://www.kaggle.com/datasets/rajandasguptaml/dermnet-copies-shared-pictures-and-grouped-folds)

### Inferences
- The CC BY-NC-ND licence applies to an upload of images the uploader did not create (dermnet.com copyright). For an FYP (non-commercial, academic) it is usable with attribution. "No derivatives" plus the third-party copyright means you should not redistribute modified or cropped copies.
- Do not use the official test split for evaluation: the Acne/Rosacea test set is almost entirely leaked from train. Re-split by picture.

### Gaps
- How many images in each folder are facial was not determined. That needs a face detector or manual review.

## Q2. subirbiswas19/skin-disease-dataset (8 infection classes)

### Takeaway
VERIFIED: 1,159 images in 8 classes. Licence **CC0** (earlier notes had this as unknown). Images come from an "Internet search". BA-impetigo has 80 train + 20 test = 100.

### Cited Findings
- Title "Skin-Disease-Dataset"; owner SUBIR BISWAS; licence **CC0: Public Domain**; source field "Internet search"; description "image collected from internet". Last updated 2023-10-14; version 1; totalBytes 18,027,504 (about 18 MB). VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/subirbiswas19/skin-disease-dataset); [API view](https://www.kaggle.com/api/v1/datasets/view/subirbiswas19/skin-disease-dataset)
- Folders under `skin-disease-datasaet/train_set` and `skin-disease-datasaet/test_set`, as train / test:
  - BA- cellulitis 136/34
  - BA-impetigo 80/20
  - FU-athlete-foot 124/32
  - FU-nail-fungus 129/33
  - FU-ringworm 90/23
  - PA-cutaneous-larva-migrans 100/25
  - VI-chickenpox 136/34
  - VI-shingles 130/33
  - Total 925 train / 234 test = 1,159 files.
  - VERIFIED. — [API list](https://www.kaggle.com/api/v1/datasets/list/subirbiswas19/skin-disease-dataset)
- Formats are mixed: 1,031 .jpg, 106 .jpeg, 20 .png, 2 .webp. VERIFIED.

### Inferences
- A CC0 label on internet-scraped images does not clear the copyright of the original photographers. Treat it as non-expert, scraped data.

### Gaps
- Facial share of the impetigo images is unknown.

## Q3. zienabesam/vitiligo-dataset

### Takeaway
VERIFIED: the current version 2 has **1,271 images: 380 vitiligo + 891 healthy skin**. Licence shown is **MIT**. The earlier "1,202 images, 961/241 split" from a citing paper does **not** match the current version.

### Cited Findings
- Title "Vitiligo Dataset"; licence **MIT**; version 2; last updated 2025-05-16; totalBytes 77,711,862 (about 78 MB). VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/zienabesam/vitiligo-dataset); [API view](https://www.kaggle.com/api/v1/datasets/view/zienabesam/vitiligo-dataset)
- Folders `Vitiligo DS/vitiligo` 380 and `Vitiligo DS/Healthy Skin` 891. There is no train/test split. Formats: 1,246 .jpg, 3 .jpeg, 22 .png. VERIFIED. — [API list](https://www.kaggle.com/api/v1/datasets/list/zienabesam/vitiligo-dataset)
- Provenance as stated:
  - The dataset is a "modification of an original Dataset", namely [shaikhshahid/vitiligo-images](https://www.kaggle.com/datasets/shaikhshahid/vitiligo-images).
  - The healthy images come from a Roboflow classification set (`classification/skin-kmutr`, "normal skin" class).
  - The sources field says images were "collected from different images across the free websites … resized", plus "a couple of images … from DermNet".
  - VERIFIED. — [API metadata](https://www.kaggle.com/api/v1/datasets/metadata/zienabesam/vitiligo-dataset)
- The parent dataset shaikhshahid/vitiligo-images has 368 .jpg in one `vitiligo` folder. Licence "Unknown"; last updated 2019-11-22; about 2.3 MB. VERIFIED. — [API view](https://www.kaggle.com/api/v1/datasets/view/shaikhshahid/vitiligo-images)

### Inferences
- The MIT licence was added by a re-uploader of scraped images. The "CC BY 4.0" in the citing paper is likely the paper's own licence or refers to an older version. Neither licence establishes rights to the underlying images.

### Gaps
- Which version the 1,202-image paper used cannot be checked from the API; only the current version's listing is returned.

## Q4. Acne datasets: nayanchaure, tapakah68, shijo96john, killa92

### Takeaway
All four were VERIFIED.
- **nayanchaure**: 1,833 acne-only files. Licence Unknown. No source stated.
- **tapakah68**: a **free sample** of 687 photos (229 folders × 3 selfies) from a commercial vendor, licensed CC BY-NC-ND 4.0.
- **shijo96john**: 4,233 images in 8 facial-concern folders, Apache 2.0. There is **no rosacea class**.
- **killa92**: 4,093 skin-**type** images (combination/dry/normal/oily), Apache 2.0. Severity scores cover only 200 images.

### Cited Findings
**nayanchaure/acne-dataset** — [Kaggle](https://www.kaggle.com/datasets/nayanchaure/acne-dataset); [API view](https://www.kaggle.com/api/v1/datasets/view/nayanchaure/acne-dataset)
- Licence **Unknown**. No sources field. Last updated 2022-10-16; version 1; totalBytes 177,163,857 (about 177 MB). VERIFIED.
- Description: "approximate 1800 images of acne … able to identify between acne-affected and unaffected faces". VERIFIED.
- Listing: **1,833 files in one `Acne` folder**. Formats: 935 .jpeg, 845 .jpg, 52 .png, and 1 stray `.ashx` file. There is no "unaffected" class. VERIFIED.
- The stray `.ashx` file suggests the images were scraped from the web (inference).

**tapakah68/skin-problems-34-on-the-iga-scale** — [Kaggle](https://www.kaggle.com/datasets/tapakah68/skin-problems-34-on-the-iga-scale); [API view](https://www.kaggle.com/api/v1/datasets/view/tapakah68/skin-problems-34-on-the-iga-scale)
- Title "Acne Recognition Dataset, 220 people"; owner KUCEV ROMAN. Licence **CC BY-NC-ND 4.0**. Version 2; last updated 2023-04-27; totalBytes 2,473,459,250 (about 2.47 GB). VERIFIED.
- Source field: "The images were collected by our team". VERIFIED.
- The description says "686 photos", "228 people … rated 3-4 stage on the IGA scale took 3 selfies: frontal, two-thirds left, two-thirds right". It also says "This is just an example of the data … buy the dataset" (commercial). VERIFIED.
- Listing: 687 .jpg in **229** numbered folders (3 per folder) plus `df.csv`. The title (220), description (228) and listing (229) disagree. VERIFIED.
- All images are IGA 3–4 (moderate/severe). There is no mild acne or clear skin.

**shijo96john/facial-skin-acne-pigmentation-pores-wrinkles** — [Kaggle](https://www.kaggle.com/datasets/shijo96john/facial-skin-acne-pigmentation-pores-wrinkles); [API view](https://www.kaggle.com/api/v1/datasets/view/shijo96john/facial-skin-acne-pigmentation-pores-wrinkles)
- Licence **Apache 2.0**. Last updated 2026-03-16; version 1; totalBytes 263,518,401 (about 264 MB). No sources field. VERIFIED.
- Folders under `dataset/`:
  - Redness 600
  - dark spots 619
  - inflammatory acne 603
  - non inflammatory acne black heads 313
  - non inflammatory acne white heads 300
  - pigmentation 600
  - pores 600
  - wrinkles 600
  - Total 4,235 files = 4,233 images + 1 .csv + 1 desktop.ini
  - VERIFIED. [API list](https://www.kaggle.com/api/v1/datasets/list/shijo96john/facial-skin-acne-pigmentation-pores-wrinkles)
- Formats: 3,684 .jpg, 447 .png, 102 .jpeg. VERIFIED.
- Correction to earlier notes: there is also a **dark spots** class. Folder names use spaces, not underscores.

**killa92/facial-skin-analysis-and-type-classification** — [Kaggle](https://www.kaggle.com/datasets/killa92/facial-skin-analysis-and-type-classification); [API view](https://www.kaggle.com/api/v1/datasets/view/killa92/facial-skin-analysis-and-type-classification)
- Owner Bekhzod Olimov. Licence **Apache 2.0**. Source field "Roboflow & manual labelling". Last updated 2026-03-04; totalBytes 171,615,143 (about 172 MB). VERIFIED.
- 4,093 .jpg, "Resized to 640x640 (Stretch)", "no image augmentation". The severity scores (0–5, 18 features) cover only 150 train + 50 validation images, in two .xlsx files. VERIFIED.
- Folders (train/valid/test):
  - combination 248/63/30
  - dry 833/257/113
  - normal 976/263/160
  - oily 815/229/106
  - Totals: normal 1,399, dry 1,203, oily 1,150, combination 341.
  - VERIFIED. [API list](https://www.kaggle.com/api/v1/datasets/list/killa92/facial-skin-analysis-and-type-classification)

### Inferences
- None of the four is expert-labelled. Only tapakah68 claims its own collection, and it is a sample of a paid product under a no-derivatives licence.

### Gaps
- Which images in shijo96john came from where, and whether the "redness" photos depict rosacea, cannot be told from the metadata.

## Q5. "Oily, Dry and Normal Skin Types Dataset" (shakyadissanayake)

### Takeaway
VERIFIED: 3,152 .jpg in train/valid/test across dry, normal and oily. Licence Apache 2.0. No source is stated.

### Cited Findings
- Slug `shakyadissanayake/oily-dry-and-normal-skin-types-dataset`. Licence **Apache 2.0**. Last updated 2024-02-20; version 1; totalBytes 136,644,479 (about 137 MB). No sources field. VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/shakyadissanayake/oily-dry-and-normal-skin-types-dataset); [API view](https://www.kaggle.com/api/v1/datasets/view/shakyadissanayake/oily-dry-and-normal-skin-types-dataset)
- Folders under `Oily-Dry-Skin-Types/` (train/valid/test):
  - dry 652/71/35 = 758
  - normal 1,104/111/59 = 1,274
  - oily 1,000/80/40 = 1,120
  - Plus 1 .txt file.
  - VERIFIED. [API list](https://www.kaggle.com/api/v1/datasets/list/shakyadissanayake/oily-dry-and-normal-skin-types-dataset)
- A related ROI version exists: "Oily & Dry Skin Dataset (ROI)", manithj/oily-and-dry-skin-dataset, Apache 2.0, updated 2024-02-20. VERIFIED that it is listed; contents not inspected. — [Kaggle search API](https://www.kaggle.com/api/v1/datasets/list?search=skin%20conditions%20image%20dataset)

### Inferences
- The split structure looks like a Roboflow export, similar to killa92, so the two may overlap. Check for duplicates before combining.

### Gaps
- Whether the images are full faces or skin crops cannot be told from file names.

## Q6. "Skin Cancer: Malignant vs. Benign" (fanconic)

### Takeaway
VERIFIED: ISIC-derived dermoscopic images. Licence shown "Unknown". 3,297 unique-path images (1,800 benign + 1,497 malignant), but the listing **contains each image twice** (top-level and `data/`), giving 6,594 files. This is dermoscopy, not facial photographs.

### Cited Findings
- Slug `fanconic/skin-cancer-malignant-vs-benign`; owner Claudio Fanconi; subtitle "Processed Skin Cancer pictures of the ISIC Archive". Licence **Unknown**. Version 4; last updated 2019-06-19. VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/fanconic/skin-cancer-malignant-vs-benign); [API view](https://www.kaggle.com/api/v1/datasets/view/fanconic/skin-cancer-malignant-vs-benign)
- Size figures disagree: the view endpoint gives totalBytes 171,612,705; the search listing gives 340,467,838. The difference is probably due to the duplicated folder (inference).
- Description: "two folders with each 1800 pictures (224x244)". "All the rights of the Data are bound to the ISIC-Archive rights … do not monetize". Source: isic-archive.com. VERIFIED.
- Listing:
  - train/benign 1,440, train/malignant 1,197, test/benign 360, test/malignant 300.
  - The same counts are repeated under `data/`. All 6,594 files are .jpg.
  - So malignant is 1,497, not 1,800 as the description says.
  - VERIFIED. [API list](https://www.kaggle.com/api/v1/datasets/list/fanconic/skin-cancer-malignant-vs-benign)

### Inferences
- Not suitable for a phone-camera facial screening app: the domain is dermoscopy. The underlying ISIC licences vary per image (CC BY / CC BY-NC).

### Gaps
- Which ISIC image IDs are included is not recorded.

## Q7. Kaggle datasets with melasma, rosacea, seborrheic dermatitis or facial-skin-disease classes

### Takeaway
The live Kaggle search found several face-oriented sets the earlier notes missed. The most relevant is **shanmukhadattaboda's "Facial Skin Conditions – Real Image Collection"** (9,791 images, 6 classes, CC0 listed, aggregated from ACNE04, SCIN, MEMI-DS, ISIC and others). Small single-condition sets exist for **melasma (187)** and **seborrheic dermatitis (349)**. Their provenance is unknown.

The "**Augmented Skin Conditions Image Dataset**" (acne/carcinoma/eczema/keratosis/milia/rosacea, 399 per class) **could not be found on Kaggle**: it returns no search hits and the guessed slug returns 404. It remains UNVERIFIED and may have been removed. Two related face sets exist with acne, actinic keratosis, BCC, eczema and rosacea classes: amellia, and its augmented copy atharpa.

### Cited Findings
**Melasma**
- `muhammadalirhojab/melasma`: 187 .jpg in a single `melasma` folder. Licence Unknown; no description or source; updated 2025-10-07; about 7.7 MB. VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/muhammadalirhojab/melasma)
- The earlier notes found no Kaggle melasma class. This set, and the Hyperpigmentation classes below, correct that.

**Rosacea**
- `meriemaadou/acne-et-rosacea`: 1,012 files with subfolders named after DermNet conditions:
  - Rosacea 234
  - Perioral dermatitis 115
  - Acne cystic 139
  - Hidradenitis suppurativa 102
  - Acne open comedo 72
  - Acne pustular 71
  - Acne keloidalis 61
  - Milia 46
  - Acne 41
  - Acne closed comedo 40
  - Acne exoriated 28
  - Acne infantile 27
  - Minocycline pigmentation 22
  - Hyperhidrosis 14
  - Licence Unknown; no description; updated 2025-04-04. VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/meriemaadou/acne-et-rosacea)
- `amellia/face-skin-disease` ("Face Skin Diseases", Bangkit 2022 capstone):
  - 5 classes, 125 each (88 train + 37 test), 625 files: Acne, Actinic Keratosis, Basal Cell Carcinoma, Eczemaa [sic], Rosacea.
  - Licence "Other (specified in description)"; updated 2022-06-10.
  - Sources stated: shubhamgoel27/dermnet, syedaun/dermatology, syedaun/20-skin-disease-directories-with-face-images.
  - VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/amellia/face-skin-disease)
- `atharpa/augmented-face-skin-diseases-dataset-12500-imgs`:
  - Same folder structure as amellia (DATA/train, DATA/testing; same five class names including "Eczemaa"), with about 2,620 files per class, 13,107 files in total (12,483 .jpeg).
  - Licence "Database: Open Database, Contents: © Original Authors"; updated 2024-06-10; no description.
  - VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/atharpa/augmented-face-skin-diseases-dataset-12500-imgs)
  - Inference: this is an augmented copy of amellia, so it is unsuitable as a test set.
- `sponishflea/classification-of-skin-diseases`: train/acne 300, eksim 297, herpes 300, panu 297, rosacea 300 (1,494 .jpg). Apache 2.0; updated 2026-01-26; built for a Telegram bot; source "*Nothing interesting*". VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/sponishflea/classification-of-skin-diseases)
- `trainingdatapro/skin-defects-acne-redness-and-bags-under-the-eyes`:
  - A free sample of 30 people (10 acne, 10 redness, 10 bags; 3 photos each; 90 images + .csv).
  - CC BY-NC-ND 4.0; updated 2023-11-16.
  - Redness "may be caused by rosacea or eczema".
  - VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/trainingdatapro/skin-defects-acne-redness-and-bags-under-the-eyes)
- `unidpro/facial-skin-condition-dataset`: the public sample is 45 .jpg in 15 folders of 3, plus a .csv. The description claims "1,200+ … of 400 people", "collected via crowdsourcing platforms", with full data via unidata.pro. CC BY-NC-ND 4.0; updated 2025-07-09. VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/unidpro/facial-skin-condition-dataset)

**Seborrheic dermatitis**
- `kiranmadevsudham/seborrheic-dermatitis`: 348 .jpg (349 files) in one folder. Apache 2.0; no description or source; updated 2024-10-01; about 11 MB. VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/kiranmadevsudham/seborrheic-dermatitis)
- DermNet's seborrheic dermatitis images sit inside its Psoriasis folder (see Q1).

**Facial multi-class (DermaLens project, uploader shanmukhadattaboda)**
- "Facial Skin Conditions – Real Image Collection", `shanmukhadattaboda/facial-skin-conditions-real-image-collection`. Licence shown **CC0**; updated 2026-10-29; about 3.18 GB. VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/shanmukhadattaboda/facial-skin-conditions-real-image-collection)
  - Folders: Acne 1,457, Fungal_infection 576, Hyper_Pigmentation 1,077, Normal_Skin 2,792, Skin_cancer 1,597, Vitiligo 2,292. Total 9,791 (8,334 .jpg, 1,457 .jpeg).
  - Stated sources: "ACNE04, DermaCon-IN, SCIN, MEMI-DS, ISIC, Figshare, Mendeley Data, Roboflow Universe, and an existing Kaggle skin-type dataset". The card says the acne class "originates from the ACNE04 research dataset" and hyperpigmentation draws on "MEMI-DS … and the indicated Roboflow resource".
  - The card also states "duplicate-group information, and complete license provenance have not yet been consolidated".
- "Facial Dermatology Image Dataset", `shanmukhadattaboda/facial-dermatology-image-dataset`. VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/shanmukhadattaboda/facial-dermatology-image-dataset)
  - The same 6 classes, pre-split "using image-similarity grouping to reduce the risk of duplicate-image" leakage.
  - Per-class (train/validation/test): Acne 1,046/195/216; Fungal 403/86/87; Hyper_Pigmentation 771/156/148; Normal_Skin 1,940/422/429; Skin_cancer 1,140/225/232; Vitiligo 1,608/336/345.
  - It includes reports/CSV files. Licence "Other (specified in description)"; updated 2026-10-30.
- "Facial Skin Disease Dataset", `shanmukhadattaboda/facial-skin-disease-dataset`: **synthetic** ("generated synthetically using the stable-diffusin 1.5"). 6,500 .png in 13 classes of about 500 each, including Rosacea, Seborrheic_Dermatitis, Hyperpigmentation, Vitiligo, Contact_Dermatitis, Eczema_Atopic_Dermatitis and NormalSkin. Licence "Open Database, Contents © Original Authors"; updated 2026-04-12. VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/shanmukhadattaboda/facial-skin-disease-dataset)

**Other facial sets**
- `osmankagankurnaz/facial-skin-diseases-dataset`: Version 1 acne only, "188 img, 114 train, 38 valid, 39 test". Distributed as **TFRecord object-detection files** (not images). Apache 2.0. Source "public sources on Google and Roboflow. Labeling was also done on Roboflow". VERIFIED. — [Kaggle](https://www.kaggle.com/datasets/osmankagankurnaz/facial-skin-diseases-dataset)

**Augmented Skin Conditions Image Dataset**
- Searches for "augmented skin", "skin conditions augmented", "augmented skin conditions", "milia" and "rosacea milia" returned no such title. The slug `syedalinaqvi/augmented-skin-conditions-image-dataset` returned 403 from the API and 404 from the HTML page. UNVERIFIED. — [Kaggle search API](https://www.kaggle.com/api/v1/datasets/list?search=augmented%20skin)

**Other search hits not inspected**
- These were listed by the search but their contents were not inspected:
  - `muhammadabdulsami/massive-skin-disease-balanced-dataset` (MIT, 11.8 GB)
  - `youssefmohmmed/human-skin-diseases-image` (Apache 2.0)
  - `syedaun/20-skin-disease-directories-with-face-images` (Unknown)
  - `shinynose/vitiligo` (CC0)
  - `rajeebpramanik/vitiligo-dataset-healthy-and-vitiligo` (CC BY 4.0)
  - `ascanipek/skin-diseases` (CC BY-NC 4.0)
  - Source: [Kaggle search API, rosacea](https://www.kaggle.com/api/v1/datasets/list?search=rosacea); [vitiligo](https://www.kaggle.com/api/v1/datasets/list?search=vitiligo); [melasma](https://www.kaggle.com/api/v1/datasets/list?search=melasma)

### Inferences
- The DermaLens "Facial Dermatology Image Dataset" is the closest ready-made match to a facial screening app. It has duplicate-aware splits and a Normal class. However:
  - It re-packages sources with their own licences (ACNE04 is academic-only, and SCIN, MEMI-DS and ISIC have their own terms), so the CC0 or "Other" label does not override them.
  - It may duplicate images the team would also take from the originals.
- meriemaadou and amellia/atharpa appear to be DermNet-derived. The folder names match DermNet condition names, and amellia states DermNet as a source. Combining them with shubhamgoel27/dermnet would create duplicates.

### Gaps
- Licences inside the DermaLens description were not fully read: the CC0 card had no licence section; the "Other" card was not inspected for its licence text.
- The provenance of the melasma (187) and seborrheic dermatitis (349) sets is undocumented.
- Facial share and expert labelling are unknown for every Kaggle set above.
