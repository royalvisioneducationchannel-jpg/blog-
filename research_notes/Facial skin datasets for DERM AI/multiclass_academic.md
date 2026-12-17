# Large academic multi-class clinical (non-dermoscopic) dermatology datasets: facial-image yield for acne, rosacea, seborrheic dermatitis, melasma, milia, normal skin (DERM-AI)

Research date: 17 Dec 2026. Counts marked **[VERIFIED-CSV]** come from metadata CSVs downloaded and counted in this session (Fitzpatrick17k from raw.githubusercontent.com, SCIN from storage.googleapis.com). Items marked **[UNVERIFIED]** are from prior knowledge or secondary snippets I could not confirm in-session. Network note: huggingface.co (API via curl), pmc.ncbi.nlm.nih.gov and dermnetnz.org were blocked or would not resolve in this session's network settings. That left the Hugging Face card checks, the PMC full text and the DermNet NZ licence page unconfirmed.

Dermoscopic datasets (HAM10000, ISIC archive/challenges, derm7pt, and the dermoscopic half of MIDAS/MILK10k) are out of scope for primary sourcing. They are not facial-condition sources and are mentioned only to exclude them.

## Q1. Fitzpatrick17k: structure, licence, and exact per-class counts

### Takeaway
Fitzpatrick17k has 16,577 rows and 114 labels. Four of the target conditions plus milia are present: acne 183, acne vulgaris 335, rosacea 102, seborrheic dermatitis 126, milia 112. There is **no melasma label and no normal/healthy class**. There is **no body-site field**, so the facial fraction requires manual inspection. The images are third-party atlas photos (DermaAmin, Atlas Dermatologico) under copyright. Groh et al.'s CC BY-NC-SA 3.0 licence covers their annotations, not clear rights to the images.

### Cited Findings
- The repo README says 16,577 clinical images were "sourced from two dermatology atlases — DermaAmin and Atlas Dermatologico", annotated with Fitzpatrick skin type by Scale AI and Centaur Labs. The images cover "114 skin conditions with at least 53 images and a maximum of 653 images per skin condition" — [Fitzpatrick17k README](https://github.com/mattgroh/fitzpatrick17k)
- CSV link: [fitzpatrick17k.csv](https://github.com/mattgroh/fitzpatrick17k/blob/main/fitzpatrick17k.csv). Its actual header **[VERIFIED-CSV]** is `md5hash,fitzpatrick_scale,fitzpatrick_centaur,label,nine_partition_label,three_partition_label,qc,url,url_alphanum` — [raw CSV](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv)
- Row count **[VERIFIED-CSV]**: 16,577 rows and 114 unique `label` values. URL hosts are `www.dermaamin.com` 12,631, `atlasdermatologico.com.br` 3,905, and empty URL 41 — [raw CSV](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv)
- Per-class counts, exact `label` strings **[VERIFIED-CSV]** — [raw CSV](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv):
  - `acne` 183 (DermaAmin 159, Atlas Dermatologico 24). FST from `fitzpatrick_scale`: 1:44, 2:65, 3:36, 4:19, 5:18, -1:1. `qc`: one row flagged "3 Wrongly labelled"
  - `acne vulgaris` 335 (all DermaAmin). FST 1:79, 2:144, 3:47, 4:42, 5:15, 6:7, -1:1
  - `rosacea` 102 (DermaAmin 99, Atlas 3). FST 1:24, 2:50, 3:17, 4:9, -1:2. No FST 5–6 rosacea images
  - `seborrheic dermatitis` 126 (DermaAmin 76, Atlas 50). FST 1:27, 2:46, 3:23, 4:22, 5:6, 6:2
  - `milia` 112 (DermaAmin 102, Atlas 10). FST 1:21, 2:44, 3:26, 4:14, 5:5, 6:1, -1:1
  - `melasma`: **0, no such label**. Normal/healthy: **no such class**
  - Related face-heavy confounders that could serve as "no target condition" negatives: `perioral dermatitis` 61, `lupus erythematosus` 410, `lupus subacute` 111, `dermatomyositis` 151, `keratosis pilaris` 78, `seborrheic keratosis` 69 (a different disease from seborrheic dermatitis)
- The `qc` column is mostly empty. Of 16,577 rows, 16,073 are blank, 348 "1 Diagnostic", 97 "5 Potentially", 32 "2 Characteristic", 17 "3 Wrongly labelled" and 10 "4 Other". Only a small QC subset was dermatologist-reviewed **[VERIFIED-CSV]** — [raw CSV](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv)
- Access: images download from the original `url` column, but "some of the links are broken". Alternatively, users "fill out this form and contact us and we can provide a link to all the images" — [Fitzpatrick17k README](https://github.com/mattgroh/fitzpatrick17k)
- Licence: the README states the work "is licensed under a Creative Commons Attribution-NonCommercial-ShareAlike 3.0 Unported License". It credits the original images to Atlas Dermatologico and DermaAmin — [Fitzpatrick17k README](https://github.com/mattgroh/fitzpatrick17k)
- Citation: Groh et al., CVPR Workshops 2021, pp. 1820–1828. Follow-up annotation paper: Groh et al., PACM HCI CSCW2 2022 — [Fitzpatrick17k README](https://github.com/mattgroh/fitzpatrick17k); [arXiv 2104.09957](https://arxiv.org/abs/2104.09957)
- A third-party GitHub project built a "facial subset" from Fitzpatrick17k including acne and rosacea, with "2,104 images across the five target classes". This is a secondary search-snippet claim, not checked in the repo — [DeepanitaAcharya/Skin-Disease-Detection](https://github.com/DeepanitaAcharya/Skin-Disease-Detection)

### Inferences
- Patient IDs: there are no patient ID columns, only `md5hash`. Several atlas photos of the same patient may exist, so a patient-level split is impossible and near-duplicate leakage is likely. Clustering by perceptual hash is recommended.
- Annotators: the condition labels come from the source atlases (the atlas authors, who are dermatologists). FST labels come from crowd services (Scale AI, Centaur Labs). This is not a re-reviewed diagnostic ground truth except for the small `qc` subset.
- The maximum candidate pool for DERM-AI from F17k is acne 518 (acne + acne vulgaris), rosacea 102, SD 126 and milia 112. Facial fraction requires manual inspection. Acne includes back/chest cases, and SD includes scalp/chest/flexural cases. Rosacea is likely mostly facial, but this was not verified.
- Licence risk: the CC BY-NC-SA 3.0 statement is permissive enough for a non-commercial academic FYP. However, the underlying images remain copyrighted by DermaAmin and Atlas Dermatologico, and Groh et al. cannot grant rights they do not hold. This is acceptable for non-commercial research training with attribution, but redistributing the images (e.g., in a public repo or app bundle) should be avoided.

### Gaps
- Total download size of the image set was not determined; the form-provided archive size is not stated in the README.
- The exact facial count per class could not be determined because there is no body-site metadata. **Facial fraction requires manual inspection.**
- DermaAmin's and Atlas Dermatologico's own copyright terms were not fetched.

## Q2. SCIN (Google, 2024): structure, licence, and exact per-class counts with head/neck filter

### Takeaway
SCIN (5,033 cases, 10,407 images) is the only large academic set here with **user-reported body-site fields** (`body_parts_head_or_neck`) and both FST and Monk skin-tone labels. Its licence permits reproduction, sharing and adaptation with attribution, with no NC clause, but forbids re-identification. Target-class yields are small: top-1 dermatologist label with head/neck = YES gives acne 32 cases / 72 images, rosacea 19 / 42, SD 8 / 19, melasma 3 / 8 and milia 0. The "LOOKS_HEALTHY" category gives a weak normal-skin source: 57 head/neck cases, 118 images.

### Cited Findings
- SCIN "contains 5,000+ volunteer contributions (10,000+ images)". It was collected from US Google Search users via consented donation, with self-reported FST, dermatologist condition labels, dermatologist-estimated FST and layperson-estimated Monk Skin Tone — [SCIN README](https://github.com/google-research-datasets/scin)
- Data is hosted in the public GCS bucket `dx-scin-public-data`. Metadata files `dataset/scin_cases.csv` and `dataset/scin_labels.csv` downloaded without registration **[VERIFIED]** — [SCIN README](https://github.com/google-research-datasets/scin); [scin_cases.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv); [scin_labels.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_labels.csv)
- `scin_cases.csv` columns **[VERIFIED-CSV]** include:
  - identity and demographics: `case_id, source, release, year, age_group, sex_at_birth, fitzpatrick_skin_type`, `race_ethnicity_*`
  - morphology and site: `textures_*`, and `body_parts_head_or_neck, body_parts_arm, body_parts_palm, body_parts_back_of_hand, body_parts_torso_front, body_parts_torso_back, body_parts_genitalia_or_groin, body_parts_buttocks, body_parts_leg, body_parts_foot_top_or_side, body_parts_foot_sole, body_parts_other`
  - symptoms and history: `condition_symptoms_*`, `other_symptoms_*`, `related_category, condition_duration`
  - images: `image_1_path..image_3_path, image_1_shot_type..image_3_shot_type`
  - other: `combined_race`

  Source: [scin_cases.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv)
- `scin_labels.csv` columns **[VERIFIED-CSV]**:
  - condition labels: `case_id, dermatologist_gradable_for_skin_condition_1..3, dermatologist_skin_condition_on_label_name, dermatologist_skin_condition_confidence, weighted_skin_condition_label`
  - FST labels: `dermatologist_gradable_for_fitzpatrick_skin_type_1..3, dermatologist_fitzpatrick_skin_type_label_1..3`
  - Monk labels: `gradable_for_monk_skin_tone_india, gradable_for_monk_skin_tone_us, monk_skin_tone_label_india, monk_skin_tone_label_us`

  Labels are differential lists with weights, e.g. `{'Acne': 0.55, ...}` — [scin_labels.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_labels.csv)
- Counts **[VERIFIED-CSV]**: 5,033 cases and 10,407 image paths. Shot types: CLOSE_UP 5,029, AT_AN_ANGLE 3,015, AT_DISTANCE 2,364. 737 cases have `body_parts_head_or_neck=YES`. 1,972 cases have an empty weighted label, i.e. ungradable or unlabelled. There are 370 distinct condition-name strings — [SCIN CSVs](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_labels.csv)
- Per-class counts, exact label strings **[VERIFIED-CSV]**. "Top-1" means the highest weight in `weighted_skin_condition_label`. "H/N" means `body_parts_head_or_neck=YES`. "H/N-only" means head/neck is the only body part reported.
  - `Acne`: in any differential 98 cases. Top-1: 61 cases / 123 images. Top-1 + H/N: 32 cases / 72 images. Top-1 + H/N-only: 20 cases
  - `Rosacea`: any 52. Top-1: 29 / 57 images. Top-1 + H/N: 19 / 42 images. H/N-only: 15
  - `Seborrheic Dermatitis`: any 46. Top-1: 14 / 31 images. Top-1 + H/N: 8 / 19 images. H/N-only: 4
  - `Melasma`: any 5. Top-1: 4 / 9 images. Top-1 + H/N: 3 / 8 images. H/N-only: 2
  - `Milia`: any 11. Top-1: 2 / 5 images. Top-1 + H/N: 0
  - Related: `Perioral Dermatitis` top-1 15 cases / 35 images (H/N 8 / 19). `Post-Inflammatory hyperpigmentation` top-1 6. `Miliaria` top-1 15 (a different disease from milia). `Keratosis pilaris` top-1 32
  - Normal/healthy: no dermatologist "normal" label. The user-chosen `related_category=LOOKS_HEALTHY` has 290 cases / 588 images, of which 57 cases / 118 images are H/N. Of the LOOKS_HEALTHY cases, 128 have no dermatologist label, but some do carry diagnoses (e.g. Urticaria 7, Insect Bite 4), so filtering is needed. The `related_category=ACNE` user category has 74 cases
- Skin tone **[VERIFIED-CSV]**:
  - US Monk labels (`monk_skin_tone_label_us`): 1:577, 2:1,660, 3:1,265, 4:687, 5:361, 6:248, 7:137, 8:57, 9:11, 10:2
  - Self-reported FST (`fitzpatrick_skin_type`) is blank for 2,530 cases

  Source: [SCIN CSVs](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv)
- Known issues per the README: 15 duplicate images appearing 42 times, 48 gradable cases without a label, and 1 missing image file — [SCIN README](https://github.com/google-research-datasets/scin)
- Licence: the "SCIN Data Use License" grants a "worldwide, royalty-free, non-sublicensable … non-exclusive, irrevocable license" to "reproduce and Share the Licensed Material" and to "produce, reproduce, and Share Adapted Material". Its conditions are attribution, and "You may not make any attempt to re-identify or re-link any of the individual data subjects … strictly prohibited". No non-commercial restriction was found in the licence text **[VERIFIED by reading LICENSE]** — [SCIN LICENSE](https://github.com/google-research-datasets/scin/blob/main/LICENSE)
- Paper: the JAMA Network Open 2024 study ran March–November 2023, with 5,749 submissions. 2,835 contributions could be assigned a differential diagnosis, and 89.0% of those were allergic, infectious or inflammatory — [doi:10.1001/jamanetworkopen.2024.46615](https://doi.org/10.1001/jamanetworkopen.2024.46615) (abstract reproduced in [SCIN README](https://github.com/google-research-datasets/scin))

### Inferences
- `case_id` is a per-contribution ID, effectively a patient-episode ID; split by `case_id`. It is not a cross-case patient ID.
- `body_parts_head_or_neck` is user-reported and covers scalp, neck and ears as well as face. Facial-only images still require visual check, especially for SD (scalp).
- SCIN images are genuine consumer smartphone photos, which makes them the best domain match for DERM-AI inference. They are also the most licence-clean of the sets reviewed, though yields per class are tiny. Use them as a test/validation domain set rather than as bulk training data.
- Annotators: US board-certified dermatologists, up to 3 per case, gave condition labels and confidence 1–5; layperson graders in the US and India gave Monk labels. This annotator detail is per the paper/README wording "dermatologist labels" and "layperson estimated Monk"; the board certification was not separately verified.

### Gaps
- Total image bucket size (GB) was not measured.
- Whether the head/neck images show the face versus the scalp/neck requires manual inspection.

## Q3. Other clinical (non-dermoscopic) academic datasets: relevance, access, licence

### Takeaway
None of the other big academic sets beat Fitzpatrick17k + SCIN for DERM-AI's classes. DDI and MIDAS are biopsy/skin-cancer focused, PAD-UFES-20 is skin-cancer only, and PASSION is African paediatric eczema/fungal/scabies/impetigo. Derm1M is huge but CC BY-NC with uncertain image provenance, and SD-198 has uncertain availability. The Kaggle "Dermnet" 23-class set merges acne and rosacea into one folder and has unclear copyright. Melasma is nearly absent from all public academic clinical sets.

### Cited Findings
- **DDI (Stanford Diverse Dermatology Images)**:
  - 656 images from 570 unique patients, retrospectively selected from Stanford pathology-confirmed cases 2010–2020, distributed via the Stanford AIMI portal (registration + agreement)
  - Terms: "personal, non-commercial research purposes"; no sharing the download link; no derivative works
  - Cite DOI 10.71718/kqee-3z39
  - DDI-2 (adds Asian patients) has its own Research-Use-Only agreement

  Sources: [AIMI DDI page](https://aimi.stanford.edu/datasets/ddi-diverse-dermatology-images); [ddi-dataset.github.io](https://ddi-dataset.github.io); [DDI-2](https://daneshjoulab.github.io/ddi2-dataset/); [Daneshjou et al., Sci Adv 2022 / arXiv 2203.08807](https://arxiv.org/abs/2203.08807v1)
- **MIDAS (MRA-MIDAS, Stanford AIMI)**: prospectively recruited, biopsy-proven skin lesions with paired dermoscopic and clinical images, 796 patients (734 Stanford, 62 Cleveland Clinic). It is skin-cancer focused — [AIMI MIDAS page](https://aimi.stanford.edu/datasets/mra-midas-Multimodal-Image-Dataset-for-AI-based-Skin-Cancer); [medRxiv 2024.06.27.24309562](https://www.medrxiv.org/content/10.1101/2024.06.27.24309562v1.full.txt)
- **PASSION (MICCAI 2024)**:
  - 1,653 patients and 4,901 images from Madagascar, Malawi and Guinea; about two-thirds are under 18
  - Conditions: eczema, fungal infections, scabies, impetigo
  - Dataset link: passionderm.github.io

  Sources: [MICCAI 2024 paper page](https://papers.miccai.org/miccai-2024/590-Paper3722.html); [arXiv 2411.04584](https://web3.arxiv.org/abs/2411.04584); [Uni Basel news](https://www.unibas.ch/en/News-Events/News/Uni-Research/AI-supported-dermatology-now-for-darker-skin-tones-too-thanks-to-a-new-data-set.html)
- **Derm1M (2025)**:
  - 1,029,761 image–text pairs from 403,563 unique images, 390 conditions, 130 concepts
  - Sources: YouTube, PubMed, medical forums, public datasets, teaching slides
  - Licence: CC BY-NC 4.0; commercial use needs separate permission
  - Files: `Derm1M_v2_pretrain.csv`, `Derm1M_v2_validation.csv`, `concept.csv`, `ontology.json`; fields include `filename`, `truncated_caption`, `label`, `image_path`
  - No body-location or skin-tone fields are documented, and per-class counts are not published
  - HF: redlessone/Derm1M. The derivative Derm1M-AgentAug is gated, CC BY-NC-ND 4.0

  Sources: [Derm1M README](https://raw.githubusercontent.com/SiyuanYan1/Derm1M/main/README.md); [arXiv 2503.14911](https://arxiv.org/abs/2503.14911v1); [HF Derm1M card](https://huggingface.co/datasets/redlessone/Derm1M/blob/main/README.md); [HF Derm1M-AgentAug](https://huggingface.co/datasets/Xieji-Li/Derm1M-AgentAug)
- **SkinCAP**: described in the Derm1M paper as "merely 4,000 image-text pairs derived from SkinCon" — [arXiv 2503.14911](https://arxiv.org/html/2503.14911v2)
- **SD-198**: 6,584 images, 198 classes (Sun et al., ECCV 2016). A review lists its host as derm.cs.sfu.ca, but current availability and licence are **[UNVERIFIED]**. SD-260 appears only in passing mentions; no host or licence was found — [ECCV 2016 chapter DOI](https://www.doi.org/10.1007/978-3-319-46466-4_13); [review listing hosts](https://arxiv.org/html/2401.14497v2)
- **Kaggle "Dermnet" (shubhamgoel27)**:
  - 23 classes, about 19,500 images, roughly an 80/20 pre-split; "acne and rosacea" is one merged class
  - Many re-uploads exist (HF WahajRaza/Dermnet, HemanthKumarK/dermnet, exper1ment/23class; Roboflow avishkar-dermnet)

  Sources: [Kaggle Dermnet](https://www.kaggle.com/datasets/shubhamgoel27/dermnet); [CS231N report](https://cs231n.stanford.edu/papers/text_file_841490530-CS231N_Final_Project_Report.pdf); [HF WahajRaza/Dermnet](https://huggingface.co/datasets/WahajRaza/Dermnet); [Roboflow avishkar-dermnet](https://universe.roboflow.com/avishkar/avishkar-dermnet)
- **Frontiers in Medicine 2021 (Xiangya-type hospital framework)**: 13,603 dermatologist-labelled images in 14 categories, including acne, rosacea and seborrheic dermatitis. The search snippet says dermoscopic; no public download link was found — [Frontiers fmed.2021.626369](https://www.frontiersin.org/journals/medicine/articles/10.3389/fmed.2021.626369/full)
- **"Deep learning based classification of facial dermatological disorders" (Computers in Biology and Medicine, 2020)**: classes acne vulgaris, psoriasis, hemangioma, seborrheic dermatitis, rosacea. Images were compiled from DermNet, DermQuest, DermWeb, Dermatoweb, so it is not an independent source — [ScienceDirect](https://www.sciencedirect.com/science/article/abs/pii/S0010482520304492)
- A systematic review found the most studied diseases in deep-learning image work were acne, psoriasis, eczema, rosacea, vitiligo and urticaria; melasma was absent from that list — [PMC10533565](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC10533565/)

### Inferences
- **Exclude or low-priority**: DDI, MIDAS, MILK10k, PAD-UFES-20, HAM10000/ISIC/derm7pt. These are neoplasm/biopsy or dermoscopic, with no or negligible acne/rosacea/SD/melasma. PASSION conditions do not overlap DERM-AI classes; it is useful at most as dark-skin negatives, licence unverified.
- **Kaggle Dermnet**: the merged "Acne and Rosacea Photos" folder cannot separate the two official DERM-AI classes without relabelling, and there is no SD-only or melasma folder. Provenance is a web scrape of dermnet.com (US Dermnet), not DermNet NZ, per my recollection of the Kaggle description **[UNVERIFIED in-session]**; no licence grant from the copyright holder. Duplication risk: the same atlas images recur in HF/Roboflow re-uploads and in "facial disorder" papers that scraped DermNet/DermQuest.
- **Derm1M**: may embed Fitzpatrick17k/other public-dataset images (README says "public datasets"), so there is duplication risk with F17k. NC licence; label strings would need mapping via `ontology.json`.
- **Overall facial yield**: the realistic licence-acceptable academic pool for DERM-AI is roughly F17k candidates (acne ≤518, rosacea ≤102, SD ≤126, milia ≤112; facial fraction requires manual inspection) plus SCIN H/N (acne 72, rosacea 42, SD 19, melasma 8 images). Melasma and normal skin must come from other sources, e.g. face-specific or synthetic sets covered by other researchers.

### Gaps
- **Kaggle Dermnet "Acne and Rosacea Photos" counts**: commonly cited as 840 train / 312 test, but **[UNVERIFIED]**. A targeted search did not confirm it, and Kaggle/HF file listings could not be fetched (huggingface.co blocked for curl).
- **PAD-UFES-20**: from prior knowledge, about 2,298 smartphone images, 6 skin-lesion classes (ACK, BCC, MEL, NEV, SCC, SEK), CC BY 4.0 on Mendeley Data. **[UNVERIFIED in-session]**; no acne/rosacea/SD/melasma classes. Irrelevant except as a negative "other lesion" source.
- **SkinCon**: from prior knowledge, concept annotations on about 3,230 F17k images + 656 DDI images; inherits their licences and overlaps 100% with F17k/DDI. **[UNVERIFIED in-session]**
- **DermaVQA / DermaVQA-DAS, MM-Skin, MILK10k**: licences and class counts not retrieved.
- **DermNet NZ**: the licensing page (dermnetnz.org) could not be reached; my understanding is that images are watermarked and AI-training use needs a paid licence, **[UNVERIFIED]**. Atlas Dermatologico, DermIS and the Hellenic Dermatological Atlas: copyright terms not fetched; assume all rights reserved unless confirmed.
- **Facial-specific Chinese/Korean multi-condition datasets** (e.g., Xiangya-Derm): no public data availability statement found. The Frontiers 2021 data availability statement could not be read (PMC blocked).
- **PASSION**: licence and access procedure not confirmed (site passionderm.github.io not fetched).
