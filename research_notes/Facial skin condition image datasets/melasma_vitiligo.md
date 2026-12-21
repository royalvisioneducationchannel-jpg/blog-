# Facial Melasma and Vitiligo (plus pigmentation) Image Datasets: Verified Catalogue

Research note scope: public image datasets for melasma, vitiligo and related facial pigmentation (PIH or hyperpigmentation), for a MobileNetV3/Flutter educational screening FYP (academic, non-commercial, Pakistan-based team). Date: 2026-12-21.

**How this was verified (read first):** In this session WebFetch and curl could NOT reach kaggle.com, huggingface.co, universe.roboflow.com, data.mendeley.com, figshare.com, arxiv.org or pmc.ncbi.nlm.nih.gov because the network blocked them. Facts about those pages come from search-engine snippets of the official pages, which is weaker than opening the page. Two sources WERE downloaded and analysed directly in this session: the **Fitzpatrick17k metadata CSV** (GitHub raw) and the **Google SCIN metadata CSVs** (Google Cloud Storage). The counts given for those two are computed here and are exact for the released metadata. No sample images were viewed for any dataset, so any claim that a dataset shows faces is either "per description" or "unverified".

---

## Q1. Melasma datasets: what exists, actual contents, licences, facial?

### Takeaway
No large, clinically labelled, openly downloadable **facial melasma classification** dataset exists. The usable options are: (a) small CC BY 4.0 Roboflow Universe projects made by students or hobbyists, mostly object detection or segmentation, with non-expert labels and unverified facial content; (b) the academic **MEMI-DS** melasma segmentation set (716 images in the paper, only a "partial" subset public on Figshare); (c) a handful of melasma cases in Google SCIN. Melasma is **absent from Fitzpatrick17k** (verified: 0 rows), and none of the sources found confirm it as an SD-198 class. Large hospital melasma datasets (VISIA or clinical, 500 to 8,010 images) are private.

### Cited Findings

**MEMI-DS (Melasma Image Dataset), academic, segmentation**
- 716 melasma images with matching annotation files, built for melasma segmentation; 10 segmentation models benchmarked (UNet, DeepLabV3+, SegFormer and others) — [Springer, ADMA 2025 chapter](https://link.springer.com/chapter/10.1007/978-981-95-3456-2_29)
- The paper says only a **partial** MEMI-DS is public, on Figshare, DOI 10.6084/m9.figshare.29209229.v1 — [Springer chapter](https://link.springer.com/chapter/10.1007/978-981-95-3456-2_29); [ResearchGate record](https://www.researchgate.net/publication/396636294_MEMI-DS_A_Benchmark_Melasma_Image_Dataset_for_Image_Segmentation)
- Published in ADMA 2025 proceedings Part II, pp. 419–430 (first author Zhenwei Zhai) — [dblp ADMA 2025](https://dblp.org/db/conf/adma/adma2025-2.html)
- Licence: a third-party GitHub PR cites the Figshare record as CC BY 4.0. **Unverified on Figshare itself**, which was blocked here — [GitHub PR citing it](https://github.com/m-ayan-asif/AI-Optimization-for-Low-Resource-Devices/pull/1)
- Unverified: how many images the public subset holds, the mask format, the image resolution, who annotated, and whether the images are facial. The images are presumably facial because melasma is mainly facial, but this was not confirmed.

**Roboflow Universe melasma projects (all community uploads)**
- melasma-segmentation (workspace melasma-ne9vc): version 4 has **1,405 images**, licence listed as **MIT** — [Roboflow](https://universe.roboflow.com/melasma-ne9vc/melasma-segmentation-z3raq) (from a search snippet; classes, annotator and facial content unverified)
- melasma_detection (artificial-future-technology): health page shows **308 images and 791 annotations** (analytics generated April 2023), so it is object detection — [Roboflow health page](https://universe.roboflow.com/artificial-future-technology/melasma_detection/health)
- Melasma Detection (task-wivjr): a classification dataset, CC BY 4.0, 2025 — [Roboflow](https://universe.roboflow.com/task-wivjr/melasma-detection) (count unverified)
- Pigmentation Melasma Dark Spots (AliRHo): **classification, 819 images**, CC BY 4.0 — [Roboflow](https://universe.roboflow.com/alirho/pigmentation-melasma-dark-spots-436l2-cybdd) (class names unverified)
- Skin Problems Detection (akash): **1,846 "melasma-acne-wrinkle" images**, CC BY 4.0, object detection — [Roboflow](https://universe.roboflow.com/akash-6ybc7/skin-problems-detection-jp4jv-8smaj) (per-class split unverified)
- skin-model-yolo (Skin): **118 melasma images**, CC BY 4.0, object detection, labels include "melasma" and "melasma, pores" — [Roboflow](https://universe.roboflow.com/skin-tjdtw/skin-model-yolo)
- pigmentation (Abbas): **69 images**, CC BY 4.0, labels include "melasma" — [Roboflow](https://universe.roboflow.com/abbas-ymni3/pigmentation-ijdal-yupuu)
- ds (wajeeha shafique): object detection, CC BY 4.0, "melasma" label, only 23 downloads — [Roboflow](https://universe.roboflow.com/wajeeha-shafique-r8p6b/ds-ixwtj)
- Other melasma projects found but with no details verified: [umm-alqura melasma](https://universe.roboflow.com/umm-alqura-ac9k1/melasma-iik5r), [project-21nwz melasma-detection](https://universe.roboflow.com/project-21nwz/melasma-detection-dmnhr), [eczema-dataset melasma](https://universe.roboflow.com/eczema-dataset/melasma-zi8ud), [melasma_skripsi](https://universe.roboflow.com/testing-jn6rc/melasma_skripsi)

**Kaggle**
- Searches did not surface any Kaggle dataset with "melasma" as a named class. Facial-skin Kaggle sets use acne, pores, wrinkles or "pigmentation" instead: "Facial Skin Condition Dataset - 1200 Image" (unidpro) lists acne, pigmentation, pores and wrinkles, and is a **limited commercial preview** with full access through the vendor — [Kaggle](https://www.kaggle.com/datasets/unidpro/facial-skin-condition-dataset)
- "Skin Diseases" (ascanipek): 38,760 images in 6 broad groups including "pigment diseases"; melasma not named — [Kaggle](https://www.kaggle.com/datasets/ascanipek/skin-diseases)
- DermNet (shubhamgoel27): 23 categories, about 19,500 images. "Light Diseases and Disorders of Pigmentation" has 143 files in the test split; whether that folder contains melasma (and how many) is unverified — [Kaggle DermNet](https://www.kaggle.com/datasets/shubhamgoel27/dermnet)
- A vitiligo CNN study states that DermNet NZ includes melasma among its classes — [Frontiers in Medicine 2021, 10.3389/fmed.2021.754202](https://www.frontiersin.org/journals/medicine/articles/10.3389/fmed.2021.754202/full)

**Fitzpatrick17k: melasma = 0 images (verified)**
- I downloaded `fitzpatrick17k.csv` (16,577 rows, 114 labels) and counted. No label contains "melasma". Related labels present: "drug induced pigmentary changes" (71), "acanthosis nigricans" (92), "lentigo maligna" (83, a cancer) — [fitzpatrick17k.csv on GitHub](https://github.com/mattgroh/fitzpatrick17k/blob/main/fitzpatrick17k.csv)

**Google SCIN: melasma is present but tiny (verified)**
- I downloaded `scin_labels.csv` and `scin_cases.csv` (5,033 cases, 10,407 image paths). "Melasma" appears in the dermatologist differential of **5 cases (12 images)**. In **4 cases (9 images)** it is the top-weighted label, and 3 of those 4 are marked "head or neck" — [SCIN repo](https://github.com/google-research-datasets/scin); [bucket dx-scin-public-data](https://console.cloud.google.com/storage/browser/dx-scin-public-data)
- "Post-Inflammatory hyperpigmentation" appears in **28 cases (61 images)**, 7 of them head or neck. It is the top label in 6 cases, 3 of them head or neck — same source, computed here.

**Private or hospital melasma datasets (not downloadable; useful only as literature)**
- VISIA facial images, 4,005 melasma and 4,005 non-melasma, for a melasma classifier (Dermatol Ther 2022). Public availability not stated in the snippet — [Springer s13555-022-00874-z](https://link.springer.com/article/10.1007/s13555-022-00874-z)
- 1,368 anonymised facial images from Wuhan First Hospital, MASI-scored by 3 dermatologists into mild (<16), moderate (16–32) and severe (32–48). Public release not confirmed — [CCID 2025, Tandfonline](https://www.tandfonline.com/doi/full/10.2147/CCID.S508580); [PubMed 40322508](https://pubmed.ncbi.nlm.nih.gov/40322508/)
- HHBSNet: 501 facial melasma images taken with a VISIA multispectral system. Self-constructed, and the paper does not appear to say it is public — [PMC12626821](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC12626821/); [PubMed 41267787](https://pubmed.ncbi.nlm.nih.gov/41267787/)
- MSD2 and MTD2: proprietary melasma sets of 500 images each from China-Japan Friendship Hospital — per the search summary of the Fitzpatrick17k-related literature results ([DermINO arXiv 2508.12190](https://arxiv.org/pdf/2508.12190)); attribution to that exact paper is unverified.

### Inferences
- A realistic, verified count of **public facial melasma images with expert labels** is well under 100 (SCIN's 9 to 12 images, plus the unknown-size public MEMI-DS subset). Community Roboflow sets could add several hundred to about 2,000 images, but their labels are non-expert, likely scraped, and probably overlap.
- Several Roboflow melasma projects are probably re-uploads or forks of each other. The same web or VISIA-style images likely appear across them, so deduplicate (for example with perceptual hashing) before splitting into train and test.
- Detection-format Roboflow exports can be turned into classification data by exporting in "folder" or classification format, or by cropping boxes. That fits MobileNetV3 classification, but box crops would not match whole-face phone photos.
- Melasma is the weakest class for this FYP. Options: merge it into a broader "hyperpigmentation (melasma/PIH/dark spots)" class, or collect local images with dermatologist confirmation in Pakistan.

### Gaps
- Exact image counts, class names, facial content and annotator identity for every Roboflow melasma project (Roboflow was blocked; snippets only).
- Size, format, licence and annotator of the public MEMI-DS Figshare subset (Figshare blocked).
- Whether melasma is an SD-198 or SD-260 class: none of the sources found list it (Leukoderma-group mapping lists Vitiligo, Pityriasis Alba and others). The full class list was not retrieved — [arXiv 2001.05878](https://arxiv.org/pdf/2001.05878)
- Number of melasma images inside DermNet Kaggle's pigmentation folder (Kaggle blocked).
- No Hugging Face dataset with a melasma class was found by search — [search result set incl. Cuebot, CleanPatrick](https://huggingface.co/datasets/Cuebot/skin-assessment-images-multisource-provenance-preserved)

---

## Q2. Vitiligo datasets: what exists, contents, licences, face vs body, Wood's lamp vs normal light?

### Takeaway
Vitiligo is far better served than melasma. Several openly downloadable two-class (vitiligo vs healthy) sets exist on Kaggle, Mendeley and Roboflow, from about 1,200 to 10,459 images, but they are **web-scraped or merged from mixed sources, mostly body or limb images, with non-expert labels, and probably overlapping**. Higher-quality sources are Fitzpatrick17k (166 vitiligo images, atlas-sourced, CC BY-NC-SA 3.0) and SCIN (6 cases, dermatologist-labelled). Wood's-lamp and paired-light clinical datasets (BLVS, JBHI 2026) are not shown to be public.

### Cited Findings

**Mendeley: "Dermatological Images for Vitiligo Disease Dataset"**
- Version 1, 26 Aug 2025, DOI 10.17632/wbvnkmbxbf.1; **10,459 images, 2 classes: healthy skin (4,127) and vitiligo (6,332)**; CC BY 4.0; contributor Md Samiul Islam (Edith Cowan University and East West University); images "collected from various sources and merged into separate classes in a folder structure" — [Mendeley Data](https://data.mendeley.com/datasets/wbvnkmbxbf/1)
- Labeller: not stated, so treat as non-expert or aggregated. Facial share, format and resolution: unverified.

**Kaggle: "Vitiligo Dataset" (zienabesam)**
- A modified version of an earlier dataset, with healthy-skin images added from a Roboflow dataset; Kaggle page lists **MIT** licence — [Kaggle](https://www.kaggle.com/datasets/zienabesam/vitiligo-dataset)
- A citing paper describes it as **1,202 images (healthy and vitiligo), split 961 train / 241 test**, and states CC BY 4.0. That conflicts with the MIT listing on Kaggle — [ResearchGate, Inception V3 vitiligo paper](https://www.researchgate.net/publication/374357542_Deep_Learning_based_Model_for_Detection_of_Vitiligo_Skin_Disease_using_Pre-trained_Inception_V3); [Frontiers dataset table lists "Kaggle, 368, unknown, VL"](https://www.frontiersin.org/journals/medicine/articles/10.3389/fmed.2021.754202/full), which suggests an older or smaller Kaggle vitiligo set.
- Other Kaggle items found but not inspected: [VitMon](https://www.kaggle.com/datasets/khulankhalzaa/vitmon21); [Skin Disease Variations Dataset, CC BY-NC-ND 4.0](https://www.kaggle.com/datasets/devdope/skin-disease-variations-dataset)

**Roboflow Universe vitiligo projects**
- Vitiligo Classification (Azizul Abedin Azmi): **4,859 images, classes "Healthy Skin" and "Vitiligo Disease"** — [Roboflow](https://universe.roboflow.com/azizul-abedin-azmi-uwbiw/vitiligo-classification-kcq5o) (licence unverified). The class names match the Mendeley set exactly, which suggests a shared origin.
- vitiligo-detection0 (several versions, about 2,100 to 3,860 images, some object detection) and Vitiligo Vision (3,860 images, June 2024) — [vitiligo-detection0 v6](https://universe.roboflow.com/vitiligo/vitiligo-detection0/dataset/6); [Vitiligo Vision v3](https://universe.roboflow.com/vitiligo-vision/vitiligo-vision/dataset/3)
- "Viti main": **semantic segmentation, 93 vitiligo images, CC BY 4.0** — [Roboflow](https://universe.roboflow.com/skin-desease/viti-main-39iw5)
- vitiligo deetcction (SKIN DISEASES DETECTION): object detection, CC BY 4.0 — [Roboflow](https://universe.roboflow.com/skin-diseases-detection/vitiligo-deetcction-ejfy4)
- Vitiligo_1 (futureofikigai): instance segmentation, licence unverified — [Roboflow](https://universe.roboflow.com/futureofikigai/vitiligo_1)
- Others: [sedki vitiligo](https://universe.roboflow.com/sedki/vitiligo-amw4r/dataset/1), [skindisaeseproject vitiligo](https://universe.roboflow.com/skindisaeseproject/vitiligo-3pvwg)

**Mendeley: other vitiligo-containing sets (found, not inspected)**
- SkinDis-India: Augmented Dataset for Psoriasis and Vitiligo. It is augmented, so there is a risk of leakage if the train and test splits are not separated by source image — [Mendeley](https://data.mendeley.com/datasets/r7kdbj2wym/2)
- SkinDiseaseBD (Bangladesh) — [Mendeley](https://data.mendeley.com/datasets/9ggd3shdr7/3); class list unverified.

**Fitzpatrick17k: vitiligo = 166 images (verified)**
- Computed from the CSV: **166 vitiligo rows**, 123 from dermaamin.com and 43 from atlasdermatologico.com.br. Fitzpatrick types: I 7, II 16, III 34, IV 42, V 39, VI 21, unknown 7. That is unusually strong dark-skin representation, which suits a Pakistan-based user group (mostly types III to V) — [fitzpatrick17k.csv](https://github.com/mattgroh/fitzpatrick17k/blob/main/fitzpatrick17k.csv)
- Licence **CC BY-NC-SA 3.0** (non-commercial, share-alike). Images must be downloaded from the original URLs (some are broken), or the full set requested through the authors' Google Form — [Fitzpatrick17k README](https://github.com/mattgroh/fitzpatrick17k)
- Label quality: built from two online atlases, and labels are not histopathology-confirmed. One review estimated a 3.4% label error rate compared with board-certified dermatologists, and found duplicates — [arXiv 2401.14497, DermaMNIST/F17k quality](https://arxiv.org/pdf/2401.14497)
- No body-site field exists. A URL-filename scan for face, lip or eyelid keywords among the vitiligo rows returned 0 hits (computed here), so the facial share is **unverified** and needs manual review.
- Related hypo- or hyperpigmentation labels in F17k that could serve as "confusers" or a "pigmentation" class: acanthosis nigricans 92, drug induced pigmentary changes 71, incontinentia pigmenti 102 (computed here).

**Google SCIN: vitiligo = 6 cases (verified)**
- Vitiligo is in the dermatologist differential for **6 cases (16 images)**, 1 of them marked head or neck. It is the top-weighted label in 2 cases (4 images). Related labels: Tinea versicolor 53 cases (108 images, 12 head or neck), Pityriasis alba 4 cases, Post-inflammatory hypopigmentation 6 cases (computed here) — [SCIN repo](https://github.com/google-research-datasets/scin)
- SCIN was collected from consenting US Google Search users on mobile devices, so the images are smartphone photos. There are 5,000+ contributions and 10,000+ images. Labels are dermatologist differentials with confidence scores, and Fitzpatrick type (eFST) and Monk skin tone are included. Released under the "SCIN Data Use License". Known issues: 15 duplicated images appearing 42 times in total, and 48 gradable cases without a label — [SCIN README](https://github.com/google-research-datasets/scin)

**Hugging Face**
- Cuebot/skin-assessment-images-multisource-provenance-preserved has an **832-image vitiligo class** partly drawn from Fitzpatrick17k. The card says it is not a clinically validated benchmark and that its licence does not grant rights in the underlying photos — [HF](https://huggingface.co/datasets/Cuebot/skin-assessment-images-multisource-provenance-preserved)
- Digital-Dermatology/CleanPatrick (a cleaned F17k-style set with data-quality labels) includes vitiligo — [HF](https://huggingface.co/datasets/Digital-Dermatology/CleanPatrick)
- HemanthKumarK/SKINgpt (vitiligo label, URLs point to DermAmin) — [HF](https://huggingface.co/datasets/HemanthKumarK/SKINgpt); skumar9/derma_clip_data (Vitiligo folder, generated captions) — [HF](https://huggingface.co/datasets/skumar9/derma_clip_data/viewer/default/train?p=338)
- Unofficial SD-198 re-upload — [HF resyhgerwshshgdfghsdfgh/SD-198](https://huggingface.co/datasets/resyhgerwshshgdfghsdfgh/SD-198)

**SD-198**
- 6,584 clinical images in 198 classes, mostly from digital cameras and mobile phones; **Vitiligo is a class** (grouped under Leukoderma together with Pityriasis Alba and others) — [arXiv 2001.05878](https://arxiv.org/pdf/2001.05878). The per-class vitiligo count is unverified. The original source is Sun et al. 2016 (ECCV).

**Wood's lamp and clinical-paired vitiligo datasets (not public as far as found)**
- BLVS: **1,027 pairs** of natural-light patient photos and Wood's-lamp images with segmentation masks, used for semi-supervised segmentation. Public release not confirmed — [ScienceDirect, Comput Biol Med 2023](https://www.sciencedirect.com/science/article/abs/pii/S0010482523007850)
- The same paper notes that other vitiligo datasets are small, RGB-only and without Wood's-lamp references, and that one of them was collected **only on facial regions** — same source.
- IEEE JBHI 2026: Mask R-CNN for vitiligo activity under Wood's lamp (Dice 90.5%, mIoU 83.1%), no public data mentioned — [doi 10.1109/jbhi.2026.3670244](https://doi.org/10.1109/jbhi.2026.3670244)
- Facial vitiligo severity study: a CNN trained on 1,309 images for binary classification (95% accuracy), compared against Wood's lamp — [ResearchGate](https://www.researchgate.net/publication/373120972_Evaluation_of_facial_vitiligo_severity_with_a_mixed_clinical_and_artificial_intelligence_approach)
- Frontiers 2021 CNN vitiligo diagnosis (Chinese clinical data, includes a table of public sources) — [Frontiers fmed.2021.754202](https://www.frontiersin.org/journals/medicine/articles/10.3389/fmed.2021.754202/full); [PMC8558218](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC8558218/)
- Uncertainty-aware domain adaptation for vitiligo segmentation in clinical photographs (Dec 2025); dataset availability not checked — [arXiv 2512.11791](https://arxiv.org/pdf/2512.11791)
- A systematic review notes that vitiligo ML studies rely on DermNet, Google Images scrapes and Kaggle — [PMC11671642](https://pmc.ncbi.nlm.nih.gov/articles/PMC11671642/); [BMC Med Inform 2024 review](https://link.springer.com/article/10.1186/s12911-024-02843-2)

### Inferences
- The large two-class vitiligo sets (Mendeley 10,459; Roboflow 4,859; Kaggle 1,202) probably share images. They use the same class names, and the Kaggle set borrowed its healthy images from Roboflow. Do not combine them without deduplication, and never let duplicates cross the train/test split.
- Their "healthy skin" class is not "healthy face" and will teach shortcuts (background, crop style). For a facial app, the negative class should be normal facial skin from other sources, and the other facial disease classes from the wider project.
- Wood's-lamp (UV) images look very different from normal-light phone photos and should be **excluded** from training a normal-camera MobileNetV3 model.
- Most vitiligo images are of hands, limbs or trunk. A realistic **verified facial** vitiligo count from expert-labelled public sources is very small: about 1 SCIN case, plus an unknown subset of F17k's 166 to be found by manual review. After manual face filtering, a plausible order of magnitude is tens to low hundreds of facial images. This is an estimate, not a measured count.

### Gaps
- Facial-image proportion in any vitiligo dataset (no sample images could be opened).
- Image format and resolution for Mendeley, Kaggle and Roboflow vitiligo sets (pages blocked).
- Licence of the Roboflow "Vitiligo Classification" set; the MIT vs CC BY 4.0 conflict for the Kaggle zienabesam set.
- Per-class vitiligo count in SD-198 and SD-260; whether the SD-198 download is still live.

---

## Q3. Who labelled the images; duplicates and noise?

### Takeaway
Only SCIN (dermatologist differentials with confidence) and the private hospital datasets have expert labels. Fitzpatrick17k uses atlas labels (generally clinician-curated, not histopathology-confirmed, about 3.4% error). All Kaggle, Roboflow and Mendeley melasma and vitiligo sets are aggregated or scraped, with no stated expert review.

### Cited Findings
- SCIN: labels are dermatologist differentials with confidence; includes eFST and Monk skin tone; 15 duplicate images (42 occurrences) — [SCIN README](https://github.com/google-research-datasets/scin)
- Fitzpatrick17k: atlas-sourced, not histopathologically confirmed, about 3.4% label error, duplicates reported — [arXiv 2401.14497](https://arxiv.org/pdf/2401.14497); [Fitzpatrick17k repo](https://github.com/mattgroh/fitzpatrick17k)
- Mendeley vitiligo: "collected from various sources and merged", no labeller stated — [Mendeley](https://data.mendeley.com/datasets/wbvnkmbxbf/1)
- Kaggle vitiligo: a modified copy of another dataset, plus Roboflow healthy images — [Kaggle](https://www.kaggle.com/datasets/zienabesam/vitiligo-dataset)
- Hugging Face Cuebot aggregate: explicitly "not a clinically validated diagnostic benchmark" — [HF](https://huggingface.co/datasets/Cuebot/skin-assessment-images-multisource-provenance-preserved)
- Private melasma sets were labelled or MASI-scored by dermatologists (for example, 3 dermatologists in the Wuhan study) — [Tandfonline CCID](https://www.tandfonline.com/doi/full/10.2147/CCID.S508580)

### Inferences
- Report Kaggle, Roboflow and Mendeley-sourced classes in the FYP as "non-expert / aggregated labels". Hold out a small dermatologist-reviewed test set (for example from SCIN, F17k or local clinic images) for honest evaluation.

### Gaps
- No annotator information on any Roboflow melasma project.

---

## Q4. Realistic number of verified FACIAL images per class; recommended sourcing

### Takeaway
Verified facial, expert-labelled public images are scarce for both conditions: melasma about 9 to 12 (SCIN) plus the MEMI-DS public subset, and vitiligo about 1 to 2 SCIN cases plus whatever share of F17k's 166 is facial. Larger counts require non-expert Roboflow, Kaggle or Mendeley data filtered manually for faces.

### Cited Findings
- SCIN head or neck flags: melasma top-label 3 of 4 cases; vitiligo any-label 1 of 6 cases; PIH any-label 7 of 28 cases; SCIN overall 737 of 5,033 cases flagged head or neck (computed here from [SCIN metadata](https://github.com/google-research-datasets/scin))
- Fitzpatrick17k vitiligo 166, melasma 0 (computed here from [F17k CSV](https://github.com/mattgroh/fitzpatrick17k/blob/main/fitzpatrick17k.csv))
- MEMI-DS 716 melasma images in the paper, partial public release — [Springer](https://link.springer.com/chapter/10.1007/978-981-95-3456-2_29)
- Roboflow melasma candidate pool: 1,405 (segmentation, MIT), 819 (classification), 308, 118, 69, and 1,846 mixed melasma/acne/wrinkle — Roboflow pages cited in Q1.

### Inferences
- **Download steps:**
  - SCIN: `gsutil -m cp -r gs://dx-scin-public-data/dataset ./scin`. Filter `scin_labels.csv` by `weighted_skin_condition_label` top label = "Melasma", "Vitiligo" or "Post-Inflammatory hyperpigmentation", then join `scin_cases.csv` on `case_id` and keep `body_parts_head_or_neck == YES`.
  - Fitzpatrick17k: filter the CSV for `label == "vitiligo"` and download each `url`, or request the full archive through the README form.
  - Kaggle: `kaggle datasets download -d zienabesam/vitiligo-dataset`.
  - Roboflow: create a free account and export with the API in "folder" (classification) or COCO format.
  - Mendeley and Figshare: direct ZIP download from the DOI page.
- **Suggested strategy:** keep **Vitiligo** as its own class (Mendeley, Roboflow or Kaggle images after face filtering and deduplication; F17k and SCIN for the test set). Merge melasma and PIH into a single **"Hyperpigmentation / Melasma"** class built from MEMI-DS public images, face-filtered Roboflow melasma classification sets (AliRHo 819, task-wivjr) and the SCIN melasma and PIH cases. Present melasma as "possible melasma or pigmentation" in the app.
- Licences: CC BY 4.0 and MIT sets are fine for an academic FYP with attribution. Fitzpatrick17k (CC BY-NC-SA 3.0) and the SCIN Data Use License allow research and educational use, but not a commercial app release without review. Images of identifiable faces raise privacy concerns even under open licences.
- **Bias:** the Roboflow and Kaggle facial-pigmentation sets are likely dominated by East Asian VISIA or cosmetic images or by web images. F17k vitiligo is relatively well-balanced across skin tones (60% of the 166 are type IV to VI). SCIN is US-only, with mostly female, under-40 contributors.

### Gaps
- No direct measurement of facial share in any non-SCIN dataset; this needs manual review or a face detector run on downloaded images.
- Hugging Face, Kaggle, Roboflow, Mendeley and Figshare pages need re-checking once network access allows. Hosts to allow: kaggle.com, huggingface.co, universe.roboflow.com, data.mendeley.com, figshare.com.
