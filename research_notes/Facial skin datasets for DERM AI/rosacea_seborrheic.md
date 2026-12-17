# Rosacea and Seborrheic Dermatitis Facial-Photo Datasets for DERM-AI (as of Dec 2026)

Research method note: Counts for Fitzpatrick17k and SCIN were computed directly in this session from the official metadata files (GitHub raw CSV; Google Cloud Storage public bucket `gs://dx-scin-public-data`). Many other hosts (PubMed/PMC, JMIR, arXiv, Kaggle, Hugging Face, Roboflow) could not be fetched in this session's network sandbox, so claims about them rest on search-engine snippets and are flagged. Nothing below that is marked "unverified" should be cited as fact in the final report without a manual check.

## Q1. Are there dedicated, public rosacea facial-photo datasets?

### Takeaway
No large, public, dermatologist-labelled rosacea facial-photo dataset was found. The largest rosacea image collections (Xiangya, ~18.6k images; Ohio State/Wake Forest Ros-NET, 166 patients) are private hospital data, while the openly released "rosacea face" data from DCU (Mohanty et al.) is SYNTHETIC (GAN-generated) and must be excluded. Real-image public options are tiny (~50-70 full faces scraped/curated from the web) or are subsets of larger multi-disease collections (see Q3).

### Cited Findings
- Zhao et al. 2021 (Xiangya Hospital, Central South University), "A Novel Convolutional Neural Network for the Diagnosis and Classification of Rosacea: Usability Study", JMIR Medical Informatics 9(3):e23415, used 24,736 clinical photos: 18,647 of rosacea patients and 6,089 of other facial diseases (acne, facial seborrheic dermatitis, eczema, etc.); ResNet-50; accuracy 0.914, AUC 0.972 for rosacea detection — [JMIR](https://medinform.jmir.org/2021/3/e23415/); [PMC8077711](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC8077711/); [PubMed 33720027](https://www.pubmed.gov/33720027/)
  - Corresponding author named in search results as Ji Li (Xiangya Hospital) — [search snippet of JMIR/PMC record](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC8077711/). The paper's data-availability statement could NOT be retrieved (JMIR/PMC blocked in this session); no public release of these images was found. Treat as "private; possibly available on request — unverified".
  - Per-class counts for the 6,089 non-rosacea images (e.g., how many facial SD) were not retrievable — gap.
- Ros-NET (Binol et al., Skin Research and Technology 2020;26(3):413-421) — Inception-ResNet-v2 / ResNet-101 to identify rosacea lesion regions in facial images — [PubMed 31849118](https://pubmed.ncbi.nlm.nih.gov/31849118/)
  - Data collected by Ohio State University Department of Dermatology and Wake Forest School of Medicine: images, clinical findings and demographics from 166 rosacea patients, 3-5 photographic angles per patient — [National Rosacea Society blog](https://www.rosacea.org/blog/2020/june/new-computer-aided-rosacea-diagnostic-tool-promising-advance); [Dermatology Times](https://www.dermatologytimes.com/view/ai-powered-diagnostic-tool-accurately-identifies-rosacea)
  - Evaluation: leave-one-patient-out on 41 patients, 256x256 patches, Dice 89.8 ± 2.6% (Inception-ResNet-v2) vs 87.8 ± 2.4% (ResNet-101) — [PubMed 31849118 (via search snippet)](https://pubmed.ncbi.nlm.nih.gov/31849118/)
  - Conflict: the NRS blog states the team used "more than 1 million patient images from existing databases" — inconsistent with the 166-patient cohort; treat with caution — [NRS blog](https://www.rosacea.org/blog/2020/june/new-computer-aided-rosacea-diagnostic-tool-promising-advance)
  - Labels are lesion segmentation masks (not image-level only). No public release found.
- A separate MDPI Applied Sciences paper (FACES) used a Johns Hopkins cohort of 40 rosacea patients and 59 controls (~600 images) — [MDPI Appl. Sci. 13(2):970](https://mdpi.com/2076-3417/13/2/970). Public availability not verified.
- Mohanty, Sutherland, Bezbradica, Javidnia (Dublin City University), "High-Fidelity Synthetic Face Generation for Rosacea Skin Condition from Limited Data" — StyleGAN2-ADA trained on ~300 real full-face rosacea images; outputs 300 SYNTHETIC faces — [arXiv 2303.04839](https://arxiv.org/pdf/2303.04839); [MDPI Electronics 13(2):395](https://mdpi.com/2079-9292/13/2/395). EXCLUDE (synthetic).
  - Mohanty's 2024 DCU PhD thesis states that the high-fidelity (synthetic) datasets for rosacea subtypes 1-3 are publicly accessible; host not identified (Zenodo not confirmed) — [DCU thesis PDF](https://doras.dcu.ie/29398/1/FINAL%20PHD%20THESIS%20PRINT_ANWESHAMOHANTY.pdf)
- Follow-on DCU/related papers on real rosacea faces report very small real test sets: ~50 real frontal rosacea faces compiled "from various sources including Kaggle, DermNet, and National Rosacea Society", manually aligned/cropped; one paper cites a University College Dublin "Irish Dataset" of 70 full-face rosacea images; authors note few full-face images and some watermarked — [arXiv 2411.07074](https://arxiv.org/pdf/2411.07074); [arXiv 2509.09841 (patch-based ResNet)](https://arxiv.org/pdf/2509.09841); [arXiv 2509.09844 (privacy-preserving ROI)](https://arxiv.org/pdf/2509.09844) — details from search snippets only; licence/availability of the "Irish Dataset" unverified.
- Kaggle: no dedicated rosacea facial dataset found by search. A Kaggle "Skin Conditions Image Dataset" (6 classes: acne, cancer, eczema, keratosis, milia, rosacea; 399 "enhanced" images per class, 2,394 total) is listed via a mirror — [hyper.ai mirror](https://hyper.ai/en/datasets/33805). Image provenance (likely web-scraped), facial fraction, annotator and licence unverified; Kaggle was unreachable in this session.
- Roboflow Universe projects mentioning rosacea: "Face Skin Diseases" (5 facial classes incl. rosacea, minimal description) — [Roboflow](https://universe.roboflow.com/facial-skin-dataset/face-skin-diseases); "Rosacea 2" — [Roboflow](https://universe.roboflow.com/ikai/rosacea-2-adhaf); "Face Disease Dataset" — [Roboflow](https://universe.roboflow.com/motorcyclehelmornot/face-disease-3xvpc/dataset/1). Image counts, annotators, provenance and licences not verifiable here (host blocked); these are user-uploaded and typically lack provenance — treat as unverified/low-trust.

### Inferences
- The Xiangya dataset is the only one large enough to train a rosacea class robustly, and it is the most promising "available on request" target, but any access would require a formal data-use agreement with a Chinese hospital (cross-border health-data rules likely apply).
- Web-compiled rosacea face sets (Kaggle/Roboflow/"50 real faces") likely re-host DermNet / atlas images whose copyright does not permit redistribution; using them in a dissertation is legally fragile.

### Gaps
- Data-availability statements for Zhao 2021 (JMIR), Ros-NET (SRT 2020) and Thomsen et al. could not be retrieved (PMC/JMIR/PubMed blocked). Thomsen et al. was not investigated in detail — gap.
- Exact image counts, licences and source URLs for Kaggle/Roboflow rosacea sets: unverified.

## Q2. Are there dedicated seborrheic dermatitis (facial) datasets?

### Takeaway
No dedicated public facial seborrheic dermatitis (SD) photo dataset was found. Published SD deep-learning work is mostly SCALP and DERMOSCOPIC (excluded), and facial SD images appear only as a minority class inside larger private (Xiangya) or public multi-disease collections (Fitzpatrick17k, SCIN).

### Cited Findings
- Frontiers in Medicine 2022 (Inner Mongolia Medical University): scalp psoriasis vs seborrheic dermatitis from 1,624 DERMOSCOPIC images of 735 patients (1,358 used) — hospital collection, no public release seen — [Frontiers 10.3389/fmed.2022.965423](https://www.frontiersin.org/articles/10.3389/fmed.2022.965423); [PMC9669613](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC9669613/). EXCLUDE (dermoscopic, scalp).
- Xiangya rosacea study's control group included "facial seborrheic dermatitis" images (counts unavailable) — [JMIR 2021 e23415](https://medinform.jmir.org/2021/3/e23415/).
- RethNet / MSLD (facial skin-problem segmentation from cosmetics-store kiosk images) — SD not listed as a label in the snippet — [arXiv 2101.02127](https://arxiv.org/pdf/2101.02127).
- The Xiangya group also built "Xiangya-Derm", a large Chinese clinical skin image database — [LABELS 2019 XiangyaDerm paper](https://airl.csu.edu.cn/PDFs/LABELS2019_XiangyaDerm.pdf); whether it is shareable and its SD/rosacea counts were not verified.

### Inferences
- Kaggle "seborrheic" classes in generic skin-disease sets are frequently scalp images or confused with "seborrheic keratosis" (a benign tumour, not dermatitis). Any SD class must be filtered by exact label string AND by manual inspection for facial location.

### Gaps
- No Chinese/Korean facial SD dataset with public access located; search did not surface one. Kaggle SD sets could not be inspected.

## Q3. Rosacea / seborrheic dermatitis subsets in larger public collections

### Takeaway
The two verifiable, legitimately accessible sources are Fitzpatrick17k (102 "rosacea" + 126 "seborrheic dermatitis" atlas images, CC BY-NC-SA 3.0 metadata, images hosted by third-party atlases) and Google SCIN (52 rosacea / 46 SD cases with dermatologist differential labels, ~73 / ~44 images from head-or-neck cases; SCIN Data Use License allowing reuse with attribution). Together they give only ~100-230 images per class, many not facial — insufficient alone; they are best used as external test/validation sets plus augmentation.

### Cited Findings

#### Fitzpatrick17k (counted in this session from the official CSV)
- CSV: https://github.com/mattgroh/fitzpatrick17k/blob/main/fitzpatrick17k.csv ; 16,577 rows; columns `md5hash, fitzpatrick_scale, fitzpatrick_centaur, label, nine_partition_label, three_partition_label, qc, url, url_alphanum` — [GitHub](https://github.com/mattgroh/fitzpatrick17k)
- Exact label strings and counts (computed): `rosacea` = 102; `seborrheic dermatitis` = 126; `perioral dermatitis` = 61 (rosacea mimic); `acne` = 183; `acne vulgaris` = 335; (`seborrheic keratosis` = 69 is a different disease — do not merge) — [fitzpatrick17k.csv](https://github.com/mattgroh/fitzpatrick17k/blob/main/fitzpatrick17k.csv)
- Rosacea images: 99 from dermaamin.com, 3 from atlasdermatologico.com.br; Fitzpatrick types 1:24, 2:50, 3:17, 4:9, unknown(-1):2. SD images: 76 DermaAmin, 50 Atlas Dermatologico; FST 1:27, 2:46, 3:23, 4:22, 5:6, 6:2. Both labelled `inflammatory` / `non-neoplastic` (computed from CSV).
- Images "sourced from two dermatology atlases — DermaAmin and Atlas Dermatologico"; 114 conditions; Fitzpatrick type labels by Scale AI and Centaur Labs (crowd/annotation services). Disease labels come from the atlases' own captions (i.e., atlas-author diagnosis, not re-verified per image by the dataset authors). Images downloadable from `url` column (some links broken) or via a request form (https://forms.gle/4fS35Kg8x9pkG2Bn9) — [Fitzpatrick17k README](https://github.com/mattgroh/fitzpatrick17k)
- Licence: README states "This work is licensed under a Creative Commons Attribution-NonCommercial-ShareAlike 3.0 Unported License" while noting "Original images collected from Atlas Dermatologico and DermaAmin" — [README](https://github.com/mattgroh/fitzpatrick17k). Copyright of the underlying images remains with the atlases; redistribution of images by the student is not clearly authorised.
- No patient IDs; duplicates/near-duplicates possible (the `qc` column exists for a quality-controlled subset).
- Facial fraction: NOT recorded in metadata — requires manual inspection.

#### SCIN — Skin Condition Image Network (Google / Stanford) (counted in this session)
- Data: public bucket `gs://dx-scin-public-data/dataset/` containing `scin_cases.csv`, `scin_labels.csv`, `scin_app_questions.csv`, `scin_label_questions.csv`, `images/`; repo https://github.com/google-research-datasets/scin — [SCIN README](https://github.com/google-research-datasets/scin)
- 5,033 cases in release CSVs (README: "5,000+ volunteer contributions (10,000+ images)"); crowdsourced via Google Search ads from US adults with informed consent; up to 3 images per case; dermatologist condition labels plus eFST and eMST labels — [SCIN README](https://github.com/google-research-datasets/scin); [JAMA Netw Open paper](https://jamanetwork.com/journals/jamanetworkopen/fullarticle/2826506)
- Label fields (labels CSV): `dermatologist_skin_condition_on_label_name`, `dermatologist_skin_condition_confidence`, `weighted_skin_condition_label` (dict of condition -> weight from up to 3 dermatologists' differentials), `dermatologist_gradable_for_skin_condition_1..3`. Body-site field (cases CSV, self-reported): `body_parts_head_or_neck`; image paths `image_1_path..image_3_path`, `image_*_shot_type` — computed from CSV headers.
- Exact label strings and counts (computed): `Rosacea` appears in 52 cases (108 images); in 33 of them the contributor marked head_or_neck (73 images). Rosacea is the TOP-weighted diagnosis in 29 cases (57 images; 19 head/neck cases, 42 images). `Seborrheic Dermatitis`: 46 cases (96 images); 20 head/neck (44 images); top-weighted in 14 cases (31 images; 8 head/neck, 19 images). `Perioral Dermatitis`: 26 cases. For comparison, labels containing "Melasma": 5 cases only.
- Head-or-neck ≠ face; scalp SD will be included — facial fraction requires manual inspection.
- Licence: "SCIN Data Use License" — worldwide, royalty-free, non-exclusive, irrevocable licence to reproduce and share, and to produce/share adapted material, with attribution; prohibits any attempt to re-identify data subjects — [SCIN LICENSE](https://github.com/google-research-datasets/scin/blob/main/LICENSE)
- README notes 15 duplicate images appearing 42 times — [SCIN README](https://github.com/google-research-datasets/scin)

#### DermNet NZ and Kaggle "Dermnet" (23-class)
- DermNet-derived datasets use the class folder "Acne and Rosacea Photos" (acne and rosacea mixed in one class) in a 23-class layout — [Roboflow dermnet](https://universe.roboflow.com/class-l9lh0/dermnet/dataset/5); [Hugging Face WahajRaza/Dermnet](https://huggingface.co/datasets/WahajRaza/Dermnet)
- The Kaggle DermNet set has about 19,500 images with an approximately 80/20 pre-provided train/test split — [Stanford CS231N report](https://cs231n.stanford.edu/papers/text_file_841490530-CS231N_Final_Project_Report.pdf). Per-class count for "Acne and Rosacea Photos" could NOT be verified (Kaggle/HF blocked; a commonly quoted 840/312 figure was not confirmed by any source found).
- Seborrheic dermatitis in DermNet-23 is believed to be merged into a "Seborrheic Keratoses and other Benign Tumors"/"Eczema"-type folder — UNVERIFIED; check folder names manually.
- DermNet offers its own separate "dermatology image dataset" of smartphone images of inflammatory skin conditions, available on request and separate from the images published on DermNet's website — [DermNet dataset page](https://dermnetnz.org/dermatology-image-dataset). This is the legitimate route for DermNet images; the Kaggle scrape's licence status is unverified and DermNet images on the website are copyrighted.

#### SD-198
- 6,584 clinical images, 198 fine-grained categories (Sun et al., ECCV 2016) — [ECCV 2016 (DOI)](https://www.doi.org/10.1007/978-3-319-46466-4_13); [mlanthology](https://mlanthology.org/eccv/2016/sun2016eccv-benchmark)
- Includes rosacea as a category — [arXiv 2404.16814](https://arxiv.org/pdf/2404.16814). SD-128 subset keeps classes with >20 images — [arXiv 1911.08705](https://arxiv.org/pdf/1911.08705). Rosacea count, presence of an SD class, and licence: unverified.

#### SkinCAP / SkinCaRe
- 4,000 images drawn from Fitzpatrick17k and DDI, densely captioned by multi-centre board-certified dermatologists; v2 (SkinCaRe) totals 7,041 cases — [arXiv 2405.18004](https://arxiv.org/abs/2405.18004v2); [GitHub SkinCaRe](https://github.com/yuhos16/SkinCaRe)
- Gated Hugging Face access with a research-use agreement: personal, non-commercial research only; not for diagnosis/patient care; raw images must be obtained from Fitzpatrick17k/DDI sources — [HF joshuachou/SkinCAP](https://huggingface.co/datasets/joshuachou/SkinCAP). Since its images are a subset of Fitzpatrick17k/DDI, it adds dermatologist captions (incl. anatomic site, useful for filtering facial images) but no new rosacea/SD images. Rosacea/SD counts not verified.

#### DDI, PAD-UFES-20, Derm1M, DermaVQA, ISIC
- Not investigated in this session beyond background knowledge; no verified rosacea/SD counts obtained — see Gaps. ISIC is predominantly dermoscopic lesion imagery (not applicable).

### Inferences
- Realistic verified pool of real, public rosacea images: ~102 (Fitzpatrick17k) + ~52-108 (SCIN, case-dependent) ≈ 150-210 images before facial filtering; SD: ~126 + ~44-96. After restricting to faces, plausibly well under 100 per class each — estimate, requires manual inspection.
- SCIN is the only one with explicit dermatologist labels and a permissive, verified licence; Fitzpatrick17k labels are atlas-caption based.
- Recommend using SCIN's `weighted_skin_condition_label` with a weight threshold (e.g., top-weighted) to reduce label noise, and grouping by `case_id` when splitting to avoid leakage.

### Gaps
- Facial fraction in Fitzpatrick17k: requires manual inspection (no body-site metadata).
- DDI, PAD-UFES-20 (largely skin-cancer lesions, believed no rosacea/SD — unverified), Derm1M, DermaVQA counts: not verified this session.
- Kaggle DermNet per-class counts: unverified.

## Q4. Legitimate access routes when public data is lacking

### Takeaway
The viable legitimate routes are: (1) request data from the Xiangya rosacea team (largest known real rosacea/facial-SD collection) under a data-use agreement; (2) request DermNet's separate smartphone inflammatory-condition dataset or licence DermNet images; (3) request full Fitzpatrick17k images via the authors' form; (4) partner with a local dermatology department for ethically approved, consented collection with dermatologist labels.

### Cited Findings
- Xiangya Hospital rosacea dataset (24,736 images; corresponding author reported as Ji Li) — contact via the JMIR paper — [JMIR e23415](https://medinform.jmir.org/2021/3/e23415/)
- DermNet "dermatology image dataset" of smartphone inflammatory-condition images, by request — [DermNet](https://dermnetnz.org/dermatology-image-dataset)
- Fitzpatrick17k image link request form — [Fitzpatrick17k README](https://github.com/mattgroh/fitzpatrick17k)
- SCIN: direct public download, no registration — [SCIN repo](https://github.com/google-research-datasets/scin)
- Ohio State/Wake Forest Ros-NET cohort (166 patients) — would require contacting the Ohio State Department of Dermatology team (B. Kaffenberger named in coverage) — [NRS blog](https://www.rosacea.org/blog/2020/june/new-computer-aided-rosacea-diagnostic-tool-promising-advance)
- DCU (Mohanty et al.) real ~300-image training set behind the synthetic faces — contact authors; note only the synthetic data was described as public — [DCU thesis](https://doras.dcu.ie/29398/1/FINAL%20PHD%20THESIS%20PRINT_ANWESHAMOHANTY.pdf)

### Inferences
- For a final-year project, combining SCIN (verified licence) + Fitzpatrick17k (non-commercial) as an honest, small benchmark, and documenting the class-imbalance gap, is defensible; scraping DermNet/atlas sites without permission is not.
- Expect rosacea and SD to be the weakest classes; consider reporting per-class metrics with confidence intervals and/or merging into a coarser "facial erythema/dermatitis" class if data stays below ~100 images.

### Gaps
- Network restrictions in this session blocked PMC, PubMed, JMIR, arXiv, Kaggle, Hugging Face and Roboflow (hosts must be allowed to verify data-availability statements and per-class counts).
