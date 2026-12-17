# Community-hosted multi-condition facial skin datasets (Kaggle, Roboflow Universe, Hugging Face, GitHub, Mendeley Data) for DERM-AI

Method note (read first): In this research session, kaggle.com, universe.roboflow.com, huggingface.co, data.mendeley.com and dermnetnz.org could not be fetched directly (DNS blocked by the session's network allowlist). Everything about those pages below comes from search-engine snippets and indexed metadata, plus secondary sources (GitHub READMEs and dataset-list repos, which could be fetched). Counts and licences marked "(snippet)" came from search snippets of the dataset page itself. They are probably accurate, but the DERM-AI team should open each page and check before citing. Nothing below is invented. Where a figure could not be found, it is listed under Gaps.

Target classes for DERM-AI: acne, rosacea, seborrheic dermatitis, melasma, no target condition (normal). Milia is exploratory.

---

## Q1. Kaggle: which multi-condition facial-skin datasets exist, and what is in them?

### Takeaway
Kaggle has many "facial skin" sets, but none covers all of DERM-AI's official classes. Most fall into three groups: (a) cosmetic-concern sets (acne, dark spots, pores, wrinkles), (b) re-uploads or mixtures of DermNet whole-body clinical images, where acne and rosacea are merged into one folder, and (c) free samples of commercial vendor sets under non-commercial, no-derivatives licences. Seborrheic dermatitis and melasma have no clean facial class on Kaggle.

### Cited Findings

**A. Face-specific, multi-condition**
- **Augmented Skin Conditions Image Dataset** (owner `syedalinaqvi`, Syed Ali Raza Naqvi, Federal Urdu University of Arts and Sciences): https://www.kaggle.com/datasets/syedalinaqvi/augmented-skin-conditions-image-dataset — 2,394 JPEGs, 6 balanced classes with 399 each: Acne, Carcinoma, Eczema, Keratosis, Milia, Rosacea. Images were augmented ("rotation, flipping, scaling, and brightness adjustments"). The number of original images is **not stated**. **No licence stated** in the index entry. Note: openmedlab labels the modality "dermatoscope". That looks like a generic catalogue field and does not describe the images, which are mixed clinical photos, and this could not be visually verified. — [openmedlab Awesome-Medical-Dataset ASCID entry](https://github.com/openmedlab/Awesome-Medical-Dataset/blob/main/resources/ASCID.md); mirror listing with the same 6 classes and 2,394 images (272.73 MB) — [hyper.ai](https://hyper.ai/en/datasets/33805)
- **Skin Issues Dataset (version 2, balanced)** (owner `ahmedismaiil`, Ahmed Ismail): https://www.kaggle.com/datasets/ahmedismaiil/skin-issues-version-2-dataset-balanced — 9,770 images (snippet). Per class: acne 2,060, blackheads 1,970, dark spots 2,126, pores 1,632, wrinkles 1,982. Provenance is vague on the page. — [Kaggle (snippet)](https://www.kaggle.com/datasets/ahmedismaiil/skin-issues-version-2-dataset-balanced)
  - An independent project that audited it reports: "The 9,770 problem images come from about 4,000 unique source photos; the rest are augmented copies." The same project says "Image sources, labelers, and licenses of the datasets are partly unknown." It used SHA-256 hashes and grouped splits by duplicate to avoid leakage. Its test set was 557 images, one per source photo. — [GitHub ddrlve/SkinSight](https://github.com/ddrlve/SkinSight)
- **Facial Skin (Acne, Pigmentation, Pores, Wrinkles)** (owner `shijo96john`): https://www.kaggle.com/datasets/shijo96john/facial-skin-acne-pigmentation-pores-wrinkles — folders: dark_spots, inflammatory_acne, non_inflammatory_acne_blackheads, non_inflammatory_acne_whiteheads, pigmentation, pores, redness, wrinkles (snippet). Counts, licence and provenance not found. — [Kaggle (snippet)](https://www.kaggle.com/datasets/shijo96john/facial-skin-acne-pigmentation-pores-wrinkles)
- **Facial Skin Analysis and Type Classification** (owner `killa92`): https://www.kaggle.com/datasets/killa92/facial-skin-analysis-and-type-classification — 4,093 facial images in folders by skin type (oily, dry, combination). Only a subset (150 train and 50 validation samples) has Excel metadata rating "various skin conditions on a severity scale of 0 to 5". These include acne and dark spots/pigmentation. Licence and provenance not found. — [Kaggle (snippet)](https://www.kaggle.com/datasets/killa92/facial-skin-analysis-and-type-classification); its use as "200 labeled faces as full-face evaluation only" — [ddrlve/SkinSight](https://github.com/ddrlve/SkinSight)
- **GlowMix: Merged Facial Skincare Dataset** (owner `drishyatomar`, Drishya Tomar): https://www.kaggle.com/datasets/drishyatomar/glowmix-merged-facial-skincare-dataset — described as combining "five popular public datasets". Only one is named in the snippets (the Skin Issues Dataset, about 9,770 images). Concerns: dark spots/pigmentation, pores, wrinkles, blackheads, acne. Labels were combined, so one image can carry several concerns. About 12,099 files, about 4 GB. — [Kaggle (snippet)](https://www.kaggle.com/datasets/drishyatomar/glowmix-merged-facial-skincare-dataset)
- **Dataset Klasifikasi Kulit Wajah** (owner `igecko`): https://www.kaggle.com/datasets/igecko/dataset-klasifikasi-kulit-wajah — Indonesian folder names: berjerawat (acne-prone), berminyak (oily), dermatitis_perioral, kering (dry), normal, penuaan (ageing), vitiligo (snippet). Counts and licence not found. — [Kaggle (snippet, via search summary)](https://www.kaggle.com/datasets/igecko/dataset-klasifikasi-kulit-wajah)
- **Facial Skin Diseases Dataset** (owner `osmankagankurnaz`): https://www.kaggle.com/datasets/osmankagankurnaz/facial-skin-diseases-dataset — despite the name, v1 is **acne only**: 188 images (114 train, 38 valid, 39 test), object detection, Apache 2.0. "Other skin diseases" are promised for later versions. — [Kaggle (snippet)](https://www.kaggle.com/datasets/osmankagankurnaz/facial-skin-diseases-dataset/data)

**B. Commercial-vendor samples (facial, real people)**
- **Skin Disease Classification Dataset / "skin defects: acne, redness and bags under the eyes"** (owner `trainingdatapro`): https://www.kaggle.com/datasets/trainingdatapro/skin-defects-acne-redness-and-bags-under-the-eyes — 3 folders (acne, redness, bags under eyes), 3 images per person. Licence **CC BY-NC-ND 4.0**. The free set is a sample, and "the full version ... includes much more photos" for sale. Redness "may be caused by rosacea or eczema", so it is **not** a rosacea diagnosis label. — [Kaggle](https://www.kaggle.com/datasets/trainingdatapro/skin-defects-acne-redness-and-bags-under-the-eyes/data); [HF mirror TrainingDataPro](https://huggingface.co/datasets/TrainingDataPro/dermatology-dataset-acne-redness-and-bags-under-the-eyes)
- **Facial Skin Condition Dataset – 1200 Image** (owner `unidpro`, UniData): https://www.kaggle.com/datasets/unidpro/facial-skin-condition-dataset — about 1,200 images of 400 people in several poses. It is a limited preview, and the full set is priced on request. — [Kaggle (snippet)](https://www.kaggle.com/datasets/unidpro/facial-skin-condition-dataset); vendor page — [unidata.pro](https://unidata.pro/datasets/facial-skin-condition-image-dataset/); a 639-image variant is listed on [Datarade](https://datarade.ai/data-products/facial-skin-condition-dataset-639-images-for-skin-condition-unidata)
- **Acne Recognition Dataset, 220 people / "skin-problems-34-on-the-iga-scale"** (owner `tapakah68`): https://www.kaggle.com/datasets/tapakah68/skin-problems-34-on-the-iga-scale — an acne set graded on the IGA scale (title only seen). Licence and counts not verified. — [Kaggle (title in search results)](https://www.kaggle.com/datasets/tapakah68/skin-problems-34-on-the-iga-scale/data)

**C. General dermatology sets that contain facial conditions (mostly DermNet-derived)**
- **Dermnet** (owner `shubhamgoel27`): https://www.kaggle.com/datasets/shubhamgoel27/dermnet — about 19,500 images in 23 categories (about 15,500 train). Acne and rosacea share one folder, "Acne and Rosacea Photos" (one snippet reports 312 files for it; the split this refers to is unclear). Eczema and "Seborrheic Keratoses" are separate classes. Seborrheic keratosis is a benign tumour and is **not** seborrheic dermatitis. — [Kaggle (snippet)](https://www.kaggle.com/datasets/shubhamgoel27/dermnet)
- Other DermNet re-uploads: [reemaloj/dermnet](https://www.kaggle.com/datasets/reemaloj/dermnet), [alisahad/dermnet-augmented-datasetno-watermark](https://www.kaggle.com/datasets/alisahad/dermnet-augmented-datasetno-watermark), [dedeikhsandwisaputra/skin-disease-dermnet](https://www.kaggle.com/datasets/dedeikhsandwisaputra/skin-disease-dermnet), [thomasrademaker/dermnetnz-100-cleaned](https://www.kaggle.com/datasets/thomasrademaker/dermnetnz-100-cleaned). Uploaders assign different licences to them: CC BY-NC-ND 4.0, CC BY-NC-SA 4.0, Apache 2.0 or "Unknown". — [search summary of these pages](https://www.kaggle.com/datasets/shubhamgoel27/dermnet)
- **Human Skin Diseases (Image)** (owner `youssefmohmmed`): https://www.kaggle.com/datasets/youssefmohmmed/human-skin-diseases-image — 21 categories, including separate Acne, Rosacea and Normal (healthy skin) classes. Provenance not stated in the snippet. — [Kaggle (snippet)](https://www.kaggle.com/datasets/youssefmohmmed/human-skin-diseases-image)
- **Massive skin disease balanced dataset** (owner `muhammadabdulsami`): https://www.kaggle.com/datasets/muhammadabdulsami/massive-skin-disease-balanced-dataset — 262,874 images, 34 classes, "Acne & Rosacea" merged, Eczema separate (snippet). The size implies heavy augmentation or merging. — [Kaggle (snippet)](https://www.kaggle.com/datasets/muhammadabdulsami/massive-skin-disease-balanced-dataset)
- **Skin Diseases** (owner `ascanipek`): https://www.kaggle.com/datasets/ascanipek/skin-diseases — 38,760 images, 6 disease groups including eczema and acne. It "combines several existing sources". — [Kaggle (snippet)](https://www.kaggle.com/datasets/ascanipek/skin-diseases)
- Others seen but not facial-specific: [sayedhossainjobayer/skin-diseases-dataset](https://www.kaggle.com/datasets/sayedhossainjobayer/skin-diseases-dataset) (acne and eczema, no rosacea), [mgmitesh/skin-disease-detection-dataset](https://www.kaggle.com/datasets/mgmitesh/skin-disease-detection-dataset) (Acne, Actinic Keratosis, Dyshidrotic Eczema, Melanoma...), [nayanchaure/acne-dataset](https://www.kaggle.com/datasets/nayanchaure/acne-dataset).
- **ACNE04 Kaggle copy** (owner `manuelhettich`): https://www.kaggle.com/datasets/manuelhettich/acne04 — a modified copy with watermarked images removed. The Kaggle licence says "Unknown", but the original ACNE04 (Wu et al., ICCV 2019) is "for academic/research use only". It is acne-only (severity and lesion boxes, 1,457 facial photos in the HF repackaging). — [search summary citing HF mirror ManuelHettich/acne04](https://huggingface.co/datasets/ManuelHettich/acne04); [HF ramadan01/ACNE04](https://huggingface.co/datasets/ramadan01/ACNE04)

### Inferences
- The Kaggle sets that are both multi-class and face-oriented define their labels as **cosmetic concerns** (dark spots, pores, wrinkles, blackheads, redness), not diagnoses. They help with "acne" and perhaps "melasma-like hyperpigmentation", but they cannot supply rosacea or seborrheic dermatitis as dermatological diagnoses.
- The only Kaggle set with both rosacea and milia as separate classes is the Augmented Skin Conditions set. Its 399 images per class are augmented from an unknown smaller base, and it has no licence, so it is weak training data and cannot be shown to be legal to use.
- On Kaggle, the "Normal" class is only available from general-dermatology sets (youssefmohmmed) or skin-type sets (killa92). Neither is a clinically verified "no target condition" class.

### Gaps
- Exact per-class counts and licences for shijo96john, igecko, youssefmohmmed, killa92 and GlowMix could not be read, because the Kaggle pages could not be fetched.
- No Kaggle dataset with a dedicated facial **seborrheic dermatitis** class or a **melasma** class was found. Several searches for these terms returned nothing relevant.
- `jhirshaikh/skin-assessment-dataset` is listed as a source by one GitHub project ([CPE310_Facial_Dermatosis datasets_links.txt](https://raw.githubusercontent.com/DelMiiYa/CPE310_Facial_Dermatosis/main/datasets_links.txt)), but no description of its contents was found.

---

## Q2. Roboflow Universe: which projects exist, and what are their annotation types and licences?

### Takeaway
Roboflow has the most facial projects with **rosacea, milia, melasma and perioral dermatitis** labels, and most carry the default CC BY 4.0. The large majority are student re-uploads or forks of the same small base sets, with no stated provenance. Object-detection projects use lesion boxes, so whole-image class labels for a classifier must be derived from those boxes.

### Cited Findings
- **Face Skin Diseases** (classification), 498 images, classes acne, eksim (Indonesian/Malay for eczema), herpes, panu (tinea versicolor), rosacea. **CC BY 4.0.** The same 498 images and 5 classes appear under at least 5 uploaders: https://universe.roboflow.com/facial-skin-dataset/face-skin-diseases , https://universe.roboflow.com/lira-bjzwk/face-skin-diseases-az7vj , https://universe.roboflow.com/ghaith-d3nsu/face-skin-diseases-ixhaz , https://universe.roboflow.com/zhesti/facial-skin-diseases-7bx6h , https://universe.roboflow.com/dev-ulz63/facial-skin-diseases-55oko (also https://universe.roboflow.com/yolov8-azfy6/facial-skin-diseases-xsubv and https://universe.roboflow.com/facial-skin-dataset/facial-skin-diseases). No paper or originating institution is cited. — [Roboflow listings (snippets)](https://universe.roboflow.com/facial-skin-dataset/face-skin-diseases)
- **Facial Skin Disease** by workspace "Classification of Facial Skin Disease Types" (classification): https://universe.roboflow.com/classification-of-facial-skin-disease-types/facial-skin-disease-7rcpm — about 1.6k images, 1 model. Classes Acne, dermatitis perioral, Milia, Rosacea. **CC BY 4.0** (snippet). Provenance not stated. — [Roboflow (snippet)](https://universe.roboflow.com/classification-of-facial-skin-disease-types/facial-skin-disease-7rcpm)
- **ACNE-MELASMA-ROSACEA** (object detection), owner workspace "acnemodel", about 11.2k images. It links to sub-projects for acne, melasma (v6) and rosacea (v2), which suggests a merge of several source projects. The same author has "DERMA" (943 images) and a "Dermalytics (backup)" with the same 11.2k count. Licence, exact URL and facial status **not verified**. — [Roboflow search class:melasma (snippet)](https://universe.roboflow.com/search?q=class%3Amelasma)
- **Skin Problems Detection** by akash (object detection): https://universe.roboflow.com/akash-6ybc7/skin-problems-detection-jp4jv-8smaj — described as "1846 melasma-acne-wrinkle images", about 1.85k images. Classes include PIH, freckles, nodules and dark circles (snippet). — [Roboflow (snippet)](https://universe.roboflow.com/akash-6ybc7/skin-problems-detection-jp4jv-8smaj)
- **Pigmentation Melasma Dark Spots** by AliRHo (classification model): https://universe.roboflow.com/alirho/pigmentation-melasma-dark-spots-436l2-cybdd — 819 skin-condition images, CC BY 4.0 (snippet). — [Roboflow (snippet)](https://universe.roboflow.com/alirho/pigmentation-melasma-dark-spots-436l2-cybdd)
- **Facial Skin** by YOLOv8 workspace: https://universe.roboflow.com/yolov8-g95es/facial-skin-zueoz — 997 images, 2 versions, classes acne scar, melasma, wrinkle (snippet). — [Roboflow (snippet)](https://universe.roboflow.com/yolov8-g95es/facial-skin-zueoz)
- Smaller or related projects: "Melasma" by ayezka (512 images, object detection); "Dark spot" by Shehneel Khan (124 images, instance segmentation); "FaceDiseaseDetection" (416 images, includes "Melasma Face"); a melasma-only project with 98 images; "face-skins" by Kelass https://universe.roboflow.com/kelass/face-skins ; "Facial Skin" by goruntu isleme https://universe.roboflow.com/goruntu-isleme-zu9xa/facial-skin-hgtm5 ; rosacea project https://universe.roboflow.com/skin-face-ixq7s/rosacea-n6xhv-jnjno . — [Roboflow search snippets](https://universe.roboflow.com/search?q=class%3Amelasma); [rosacea link via CPE310 datasets_links.txt](https://raw.githubusercontent.com/DelMiiYa/CPE310_Facial_Dermatosis/main/datasets_links.txt)
- An Indonesian-label Roboflow face set with classes eksim, flek_hitam (dark spots), herpes, jerawat (acne), komedo (blackheads), kutil (warts), milia, panu exists (URL not captured). — [Roboflow search class:milia (snippet)](https://universe.roboflow.com/search?q=class%3Amilia). The GitHub repo alagusundaramramesh/FSD expects the same Indonesian folder taxonomy (blackhead, eksim, flek hitam, herpes, jerawat, milia, panu, rosacea, tineafasialis) but does not name or include its data source. — [GitHub FSD](https://github.com/alagusundaramramesh/FSD)
- DermNet is also re-uploaded on Roboflow (e.g. "Avishkar dermnet", 23 classes including "Acne and Rosacea Photos"; "Dermnet Image Dataset" with 1,406 images). — [Roboflow avishkar-dermnet](https://universe.roboflow.com/avishkar/avishkar-dermnet); [Roboflow class-l9lh0/dermnet](https://universe.roboflow.com/class-l9lh0/dermnet/dataset/5)

### Inferences
- CC BY 4.0 on Roboflow is the **uploader's declaration**. If the images were scraped (e.g. from DermNet or Google Images), the uploader had no right to grant that licence, so it does not protect downstream users.
- The 498-image acne/eksim/herpes/panu/rosacea set is one dataset copied many times. Treat all copies as one source and never combine them, or the merged set will contain duplicates that leak across splits.
- The 1.6k-image Acne/Milia/Rosacea/Perioral-dermatitis project is the closest community match to DERM-AI's rosacea and milia needs, but its provenance is unknown.
- The "ACNE-MELASMA-ROSACEA" (11.2k) project is the largest melasma source found, but it looks like a merge of other Roboflow projects, so the effective number of unique images is probably much lower. This is an inference and was not verified.

### Gaps
- Licence, exact URL, face-only status and per-class counts for ACNE-MELASMA-ROSACEA / Dermalytics could not be verified.
- Per-class counts for every Roboflow project are missing, because Roboflow pages could not be fetched.
- No Roboflow project with a seborrheic dermatitis facial class was found.

---

## Q3. Hugging Face, GitHub and Mendeley Data: what is available?

### Takeaway
Hugging Face mostly mirrors the same Kaggle and vendor sets, plus a few aggregations. Mendeley Data has clinic-collected sets with better documentation, but they are mostly not face-specific and do not match DERM-AI's classes. GitHub hosts code that points at Kaggle and Roboflow data rather than original datasets. The one rigorously consented, dermatologist-labelled community-accessible set found is Google's SCIN, which is crowdsourced and not face-only.

### Cited Findings
**Hugging Face**
- **Cuebot/skin-assessment-images-multisource-provenance-preserved**: https://huggingface.co/datasets/Cuebot/skin-assessment-images-multisource-provenance-preserved — 20,153 images, 16 classes, including acne 1,193 and rosacea 1,210. Sources include Fitzpatrick17k. The card warns that "The annotation license does not itself establish rights in the underlying photographs." — [HF (snippet)](https://huggingface.co/datasets/Cuebot/skin-assessment-images-multisource-provenance-preserved)
- **khanusa/facial-skin-conditions**: https://huggingface.co/datasets/khanusa/facial-skin-conditions — 1,103 real facial images with structured extractions for acne and pigmentation. Text is in Vietnamese. Licence not seen. — [HF (snippet)](https://huggingface.co/datasets/khanusa/facial-skin-conditions)
- **UniDataPro/facial-skin-condition-dataset** (vendor, 1,200+ images of 400 people): https://huggingface.co/datasets/UniDataPro/facial-skin-condition-dataset ; **TrainingDataPro** and **UniqueData** acne/redness/bags mirrors, CC BY-NC-ND 4.0, sample only. — [HF TrainingDataPro](https://huggingface.co/datasets/TrainingDataPro/dermatology-dataset-acne-redness-and-bags-under-the-eyes); [HF UniqueData](https://huggingface.co/datasets/UniqueData/dermatology-dataset-acne-redness-and-bags-under-the-eyes)
- **ACNE04 mirrors** (ramadan01/ACNE04, ManuelHettich/acne04; "Layered-Labs/ACNE04" is described as having 1,457 facial photos with 4-level grades and lesion boxes). Academic/research use only, per original authors. — [HF ramadan01/ACNE04](https://huggingface.co/datasets/ramadan01/ACNE04); [HF ManuelHettich/acne04](https://huggingface.co/datasets/ManuelHettich/acne04)
- **Derm1M** (redlessone/Derm1M): 1,029,761 image–text pairs, 403,563 images, 390 conditions, CC BY-NC 4.0. It is a large web-sourced vision–language set and not face-specific. — [HF](https://huggingface.co/datasets/redlessone/Derm1M)
- DermNet mirrors on HF: WahajRaza/Dermnet, HemanthKumarK/dermnet, rkdeva/Dermnet-Test-4. — [HF WahajRaza/Dermnet](https://huggingface.co/datasets/WahajRaza/Dermnet)
- Excluded as non-image: Mreeb/Dermatology-Question-Answer-Dataset-For-Fine-Tuning (text Q&A); brucewayne0459/Skin_diseases_and_care (content not verified). — [HF](https://huggingface.co/datasets/Mreeb/Dermatology-Question-Answer-Dataset-For-Fine-Tuning)

**Mendeley Data (peer-curated, DOI-backed)**
- **Dermatological Conditions Image Dataset for Skin Lesion Classification**, v1, 27 Oct 2025, DOI 10.17632/9spyh3n2nc.1: https://data.mendeley.com/datasets/9spyh3n2nc/1 — includes an Acne class (comedones, papules, pustules, nodules) and a Hyperpigmentation class ("including melasma and post-inflammatory hyperpigmentation"). Images were anonymised, and use is "strictly for academic and research purposes". Not stated to be facial. Per-class counts not seen. A related Mendeley listing reports acne 1,148, vitiligo 2,016, hyperpigmentation 700, nail-psoriasis 2,520, SJS-TEN 3,164, but it may be a different entry. — [Mendeley (snippet)](https://data.mendeley.com/datasets/9spyh3n2nc/1)
- **Multi-Class Skin Disease Image Dataset with Severity Levels** (Bahria University): https://data.mendeley.com/datasets/6sjcrtg54p/1 — acne and eczema, each graded mild, moderate or severe, plus normal skin and a miscellaneous class. — [Mendeley (snippet)](https://data.mendeley.com/datasets/6sjcrtg54p/1)
- **SkinDisNet**, v2, 26 Jun 2025, DOI 10.17632/yj3md44hxg.2: https://data.mendeley.com/datasets/yj3md44hxg/2 — 1,710 smartphone images (plus 11,970 augmented) from 416 patients at Rangpur Medical College and Shahid Syed Nazrul Islam Medical College (Bangladesh), taken during dermatologist consultations. Classes: atopic dermatitis, contact dermatitis, eczema, scabies, **seborrheic dermatitis**, tinea corporis. Body-wide, not face-only. Licence not seen. — [Mendeley (snippet)](https://data.mendeley.com/datasets/yj3md44hxg/2); [Data in Brief article](https://www.sciencedirect.com/science/article/pii/S2352340925009606)
- Mendeley "Skin Disease Classification Dataset" https://data.mendeley.com/datasets/3hckgznc67/1 and "MonkeyPox" https://data.mendeley.com/datasets/st6kggjr23/1 (contains Acne levels 1–3) were also surfaced, but neither is a facial multi-condition set. — [Mendeley search results](https://data.mendeley.com/datasets/3hckgznc67/1)

**GitHub**
- **Google SCIN** https://github.com/google-research-datasets/scin — 10,408 images from 5,033 US contributors, collected with online informed consent and labelled by dermatologists (labels assigned retrospectively, "not equivalent to a clinical diagnosis"). Released under the "SCIN Data Use License", which prohibits re-identification. Google's FAQ says downloaders may use the images for commercial, research and development purposes. Not face-only. — [GitHub SCIN](https://github.com/google-research-datasets/scin); [Google Research blog](https://research.google/blog/scin-a-new-resource-for-representative-dermatology-images/); [arXiv 2402.18545](https://arxiv.org/abs/2402.18545)
- **DelMiiYa/CPE310_Facial_Dermatosis**: a 4-class facial classifier (acne, rosacea, dermatitis, normal) trained "on smartphone-captured imagery". It uses pHash deduplication and subject-level grouping, and tests externally on SCIN (337 images, 149 cases). Its datasets_links.txt lists its sources as Kaggle jhirshaikh/skin-assessment-dataset, trainingdatapro skin-defects, osmankagankurnaz facial-skin-diseases and acne-yolov8, muhammadabdulsami massive balanced, tapakah68 IGA, Google SCIN, Roboflow facial-skin-dataset/face-skin-diseases, and Roboflow skin-face rosacea. — [GitHub repo](https://github.com/DelMiiYa/CPE310_Facial_Dermatosis); [datasets_links.txt](https://raw.githubusercontent.com/DelMiiYa/CPE310_Facial_Dermatosis/main/datasets_links.txt)
- **Vinutadodmani123456/ML-Project-Zip**: an MCA academic project with classes Acne, Rosacea, Melasma, Facial Eczema and Seborrheic Dermatitis, which matches DERM-AI's taxonomy. The README does not identify a public image source (repo contents API was not accessible). — [README](https://raw.githubusercontent.com/Vinutadodmani123456/ML-Project-Zip/main/README.md)
- **AdamPyAnalyst/skin-diseases-image-dataset**: general (melanoma, eczema, psoriasis), not facial. — [GitHub](https://github.com/AdamPyAnalyst/skin-diseases-image-dataset)
- **FSDNet** (Saleh et al.) built a facial set of 20,000 images "collected from different sources" with 8 facial diseases: acne, actinic keratosis, angioedema, blepharitis, eczema, melasma, rosacea, vitiligo. It also has normal-skin and no-face classes. No public release was found. — [Springer, Machine Vision and Applications](https://link.springer.com/article/10.1007/s00138-021-01259-6); [ResearchGate figure](https://www.researchgate.net/figure/Images-from-our-dataset-referring-to-the-ten-classes-eight-facial-skin-diseases-acne_fig4_358312621)

### Inferences
- For DERM-AI's seborrheic dermatitis class, the only documented, clinic-collected, dermatologist-associated public source found is SkinDisNet (Mendeley). It is not face-specific, so facial images would need to be filtered by hand.
- SCIN is the best-documented source for consent and dermatologist labels, and it may contain facial acne, rosacea and dermatitis cases, which would need filtering. It is also a sensible external test set, as CPE310 used it.
- The ML-Project-Zip and CPE310 repos show that other students have built these exact taxonomies from the Kaggle and Roboflow mixtures above. This confirms there is no better hidden community source.

### Gaps
- Per-class counts for the Mendeley Dermatological Conditions set and its licence (CC BY 4.0 is common on Mendeley, but was not confirmed) could not be verified.
- The number of facial images in SCIN for acne, rosacea and seborrheic dermatitis was not determined.
- The full Cuebot class list and whether it has melasma, seborrheic dermatitis, milia or normal classes were not verified.

---

## Q4. Provenance, duplication and legal risk

### Takeaway
Most community facial-skin sets come from undeclared web scraping, DermNet re-uploads, augmented copies or vendor samples. DermNet's own licence **explicitly prohibits AI training on its website images**. Copies of the same base sets circulate under several names, which creates a high risk of train/test leakage when sets are merged.

### Cited Findings
- DermNet's image licence has a clause titled "Prohibited Use of Images for AI Training": "the freely available watermarked images on this website may not be used for AI training". DermNet instead sells a licensable dataset priced per image. — [DermNet image licence](https://dermnetnz.org/image-licence); [DermNet dermatology image dataset](https://dermnetnz.org:443/dermatology-image-dataset)
- Kaggle DermNet uploads carry uploader-chosen licences (CC BY-NC-ND 4.0, CC BY-NC-SA 4.0, Apache 2.0, Unknown). One paper states that DermNet images are under CC BY-NC-ND 3.0 NZ. — [Springer paper on childcare skin app](https://link.springer.com/article/10.1007/s40998-026-01018-1); [Kaggle dermnet](https://www.kaggle.com/datasets/shubhamgoel27/dermnet)
- The Kaggle DermNet copy has no patient-level deduplication, so near-duplicates of the same patient cross splits. — [GitHub NamDoji/skinDisease (search summary)](https://github.com/NamDoji/skinDisease)
- One student project found 33 exact duplicates in a raw Kaggle skin set, 32 of them bit-identical between the author's default train and val folders. Another removed 4,074 duplicates with dHash across merged Kaggle sources. — [GitHub aricksss](https://github.com/aricksss/skin-disease-cnn-assignment-tharik-akbar); [GitHub alexroehrs/pathovision_model](https://github.com/alexroehrs/pathovision_model)
- Peer-reviewed audit: in Fitzpatrick17k, manual review confirmed 98.39% of embedding-flagged pairs (1,402 images) were duplicates. The audit also found leakage and mislabelling in DermaMNIST and Fitzpatrick17k. — [arXiv 2401.14497 / Sci Data 2025](https://arxiv.org/html/2401.14497)
- Skin Issues v2: about 4,000 unique photos inflated to 9,770 by augmentation. Sources, labellers and licences are "partly unknown". — [ddrlve/SkinSight](https://github.com/ddrlve/SkinSight)
- The Augmented Skin Conditions set has an undisclosed original count and no licence. — [openmedlab ASCID](https://github.com/openmedlab/Awesome-Medical-Dataset/blob/main/resources/ASCID.md)
- The Roboflow 498-image Face Skin Diseases set exists as at least 5 identical-looking uploads with no source cited. — [Roboflow listings](https://universe.roboflow.com/facial-skin-dataset/face-skin-diseases)
- GlowMix merges 5 sets, including Skin Issues, so combining GlowMix with Skin Issues duplicates the data. — [Kaggle GlowMix (snippet)](https://www.kaggle.com/datasets/drishyatomar/glowmix-merged-facial-skincare-dataset)
- ACNE04 is academic/research use only. Its Kaggle copy says "Unknown" licence. — [HF ManuelHettich/acne04](https://huggingface.co/datasets/ManuelHettich/acne04)
- Vendor sets (TrainingData, UniData) are CC BY-NC-ND 4.0 samples, so derivatives are not allowed. Whether a trained model counts as a derivative is legally unsettled. — [HF TrainingDataPro](https://huggingface.co/datasets/TrainingDataPro/dermatology-dataset-acne-redness-and-bags-under-the-eyes)

### Inferences
- Any Kaggle, Roboflow or HF folder named "Acne and Rosacea Photos", or showing a DermNet watermark, should be assumed to be DermNet-derived. DermNet now explicitly forbids AI training on those images, even though the uploaders' licences say otherwise.
- Identifiable facial photographs scraped from the web carry privacy and consent risk (e.g. GDPR special-category health data). None of the scraped community sets document consent. The exceptions are SCIN (online informed consent), SkinDisNet (clinical collection) and the vendor sets, whose vendors claim consent.
- Before merging any community sets, DERM-AI should run perceptual-hash (pHash/dHash) deduplication across all sources and split by source image, not by augmented file.

### Gaps
- No published audit specifically measuring overlap between Kaggle facial-skin sets and DermNet or Google Images was found.
- The full DermNet licence text could not be read (only snippets).

---

## Q5. How reliable are the labels (dermatologist-confirmed, researcher-assigned or unknown)?

### Takeaway
Almost all community facial-skin labels are **unknown or uploader-assigned**. The only label sources with documented clinical involvement are SCIN (dermatologist labels, retrospective), SkinDisNet (dermatologist consultations), ACNE04 (expert grading in the original paper) and DermNet's own captions (curated by dermatologists at source, but provenance is lost in re-uploads).

### Cited Findings
| Dataset | Label source | Basis |
|---|---|---|
| Google SCIN | Dermatologist-assigned (retrospective, not clinical diagnosis) | [Google blog](https://research.google/blog/scin-a-new-resource-for-representative-dermatology-images/) |
| SkinDisNet (Mendeley) | Collected at dermatologist consultations; diagnosis in metadata | [Mendeley](https://data.mendeley.com/datasets/yj3md44hxg/2) |
| ACNE04 (Kaggle/HF mirrors) | Research-team grading (Wu et al., ICCV 2019) | [HF mirror](https://huggingface.co/datasets/ManuelHettich/acne04) |
| Mendeley Dermatological Conditions (9spyh3n2nc) | Researcher-assigned; class definitions given; labeller not stated in snippet | [Mendeley](https://data.mendeley.com/datasets/9spyh3n2nc/1) |
| DermNet re-uploads (Kaggle/HF/Roboflow) | Originally DermNet captions; uploader folder mapping | [Kaggle](https://www.kaggle.com/datasets/shubhamgoel27/dermnet) |
| Skin Issues v2, GlowMix, shijo96john, killa92 | Unknown ("labelers ... partly unknown") | [SkinSight](https://github.com/ddrlve/SkinSight) |
| Augmented Skin Conditions (syedalinaqvi) | Unknown | [openmedlab](https://github.com/openmedlab/Awesome-Medical-Dataset/blob/main/resources/ASCID.md) |
| Roboflow face-skin-diseases (498), facial-skin-disease-7rcpm (1.6k), ACNE-MELASMA-ROSACEA | Unknown (uploader) | [Roboflow](https://universe.roboflow.com/facial-skin-dataset/face-skin-diseases) |
| TrainingData / UniData vendor samples | Vendor-assigned; "redness" is a symptom, not a diagnosis | [Kaggle](https://www.kaggle.com/datasets/trainingdatapro/skin-defects-acne-redness-and-bags-under-the-eyes/data) |

### Inferences
- With unknown labels, "melasma" or "dark spots" in community sets may include freckles, PIH, lentigines or acne marks. The akash Roboflow project explicitly lists PIH and freckles next to melasma. DERM-AI's melasma class therefore needs manual re-review, ideally by a clinician, before training.
- A merged acne-and-rosacea folder (DermNet) cannot be split into separate classes without relabelling every image.

### Gaps
- No community facial dataset documents inter-rater agreement or a dermatologist review protocol.

---

## Q6. Which community datasets are most credible and usable for an academic FYP, and which should be avoided?

### Takeaway
No single community dataset can serve as DERM-AI's backbone. The most defensible approach is to use documented, consented or clinically collected sources (SCIN, SkinDisNet, Mendeley 9spyh3n2nc, ACNE04 under academic terms) where possible. Roboflow and Kaggle facial sets should be used only as supplementary, deduplicated and re-reviewed data, with their limitations stated openly. DermNet-derived copies should be avoided for training.

### Cited Findings (supporting the ranking)
- SCIN: consent, dermatologist labels, licence allowing research and commercial use. — [GitHub SCIN](https://github.com/google-research-datasets/scin); [Google blog](https://research.google/blog/scin-a-new-resource-for-representative-dermatology-images/)
- SkinDisNet: DOI, named hospitals, smartphone clinical images, seborrheic dermatitis class. — [Mendeley](https://data.mendeley.com/datasets/yj3md44hxg/2)
- Mendeley 9spyh3n2nc: DOI, anonymised, acne and hyperpigmentation (incl. melasma), academic use. — [Mendeley](https://data.mendeley.com/datasets/9spyh3n2nc/1)
- ACNE04: published benchmark, academic use only. — [HF mirror](https://huggingface.co/datasets/ramadan01/ACNE04)
- DermNet forbids AI training on its website images. — [DermNet licence](https://dermnetnz.org/image-licence)

### Tiered recommendation (inference, based on the findings above)

**Tier 1: use, with citation (best provenance)**
1. Google SCIN (GitHub): filter facial acne, rosacea, dermatitis and normal cases. Best as an external test set.
2. SkinDisNet (Mendeley): seborrheic dermatitis source (filter facial images).
3. Mendeley Dermatological Conditions 9spyh3n2nc: acne and hyperpigmentation/melasma (check for facial images and the licence).
4. ACNE04 (official or HF/Kaggle mirror, academic terms): acne class, faces only.

**Tier 2: usable with caveats (facial, real photos, CC BY 4.0 declared, unknown provenance). Deduplicate, re-review labels and disclose limitations.**
5. Roboflow "Facial Skin Disease" (Acne / Milia / Rosacea / Perioral dermatitis, about 1.6k) — https://universe.roboflow.com/classification-of-facial-skin-disease-types/facial-skin-disease-7rcpm
6. Roboflow "Face Skin Diseases" 498-image set (use **one** copy only) — https://universe.roboflow.com/facial-skin-dataset/face-skin-diseases
7. Roboflow melasma projects (ACNE-MELASMA-ROSACEA, akash Skin Problems Detection, AliRHo Pigmentation Melasma Dark Spots, YOLOv8 Facial Skin). Lesion boxes must be converted to image labels, and melasma labels re-checked.
8. Kaggle Skin Issues v2 / shijo96john (acne, dark spots). Deduplicate back to the about 4,000 unique photos.

**Tier 3: avoid for training (cite only as related work)**
- All DermNet re-uploads (Kaggle shubhamgoel27, reemaloj, alisahad, etc.; HF WahajRaza/HemanthKumarK; Roboflow avishkar-dermnet), because DermNet prohibits AI training. Also Massive skin disease balanced (262,874; merged and augmented) and ascanipek (merged).
- Augmented Skin Conditions (syedalinaqvi): no licence, unknown base count, already augmented.
- GlowMix: duplicates Skin Issues, labels merged.
- Vendor samples (TrainingData/UniData, CC BY-NC-ND 4.0): no derivatives, small, and "redness" is not rosacea.
- osmankagankurnaz "Facial Skin Diseases": misleadingly named, acne only (188 images).

### Gaps
- No community dataset was found that provides a clinically verified "no target condition" facial class. Normal-skin images would need to come from SCIN normal or "no condition" submissions or similar sources, or be collected with consent.
- Melasma and seborrheic dermatitis remain under-served. A clean facial set exists for neither on any of the five platforms.
- Licences for several Tier 2 and Tier 3 Kaggle sets could not be read directly, because Kaggle was unreachable from the session.
