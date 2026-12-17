# Acne facial-photograph datasets for DERM-AI (inventory, as of December 2026)

> Scope: real human facial photographs (not dermoscopy, histopathology or synthetic images) with image-level or lesion-level acne labels, for use as the "acne" class in a 5-class MobileNetV3 facial classifier (acne / rosacea / seborrheic dermatitis / melasma / no target condition).
>
> **Verification limits of this run:** the research sandbox could fetch only github.com and raw.githubusercontent.com directly. openaccess.thecvf.com, arxiv.org, orca.cardiff.ac.uk, kaggle.com, huggingface.co, universe.roboflow.com, pmc.ncbi.nlm.nih.gov and gts.ai all failed DNS resolution in this session. So the GitHub facts below were read first-hand, and everything else comes from search-engine snippets of those pages. Search snippets can be wrong (see the conflicting ACNE04 per-grade counts below). Anything not read first-hand is marked **(snippet-level)**. Treat Kaggle, Hugging Face and Roboflow licence strings and image counts as **unverified / requires manual inspection** until someone opens the page.

## Q1. Which acne facial-photo datasets exist, and what do they contain?

### Takeaway
There is one well-established public, research-grade acne facial dataset with expert labels: **ACNE04** (Wu et al., ICCV 2019; 1,457 images, 4 Hayashi severity grades, lesion boxes). A re-labelled subset (**ACNE04-v2**, 1,204 images) and a small high-quality, dermatologist-annotated set (**AcneSCU**, 276 VISIA images, available by e-mail request only) also exist. Everything else falls into four groups:
- commercial samples (the TrainingData/"tapakah68" IGA selfie set)
- private clinical datasets (Microsoft/Nestlé 4,700 selfies; a Japanese 349-image IGA set; Chinese hospital cohorts)
- lesion-type crowd uploads on Kaggle and Roboflow of unclear provenance, many of them ACNE04 or DermNet re-uploads
- generic multi-disease Mendeley sets in which acne is one class.

### Cited Findings

**A. ACNE04 (Wu et al., ICCV 2019), the primary candidate**
- The paper is "Joint Acne Image Grading and Counting via Label Distribution Learning", Wu, Ni, Jie, Lai, Cheng, She and Yang, ICCV 2019, pp. 10642–10651. — [CVF open access](https://openaccess.thecvf.com/content_ICCV_2019/html/Wu_Joint_Acne_Image_Grading_and_Counting_via_Label_Distribution_Learning_ICCV_2019_paper.html) (snippet-level); [GitHub xpwu95/LDL](https://github.com/xpwu95/LDL)
- **Official download links**, read directly from the repo README:
  - Baidu: https://pan.baidu.com/s/15JQlymnhnEmEt8Q5zpJQDw (password `fbrm`)
  - Google Drive: https://drive.google.com/drive/folders/18yJcHXhzOv7H89t-Lda6phheAicLqMuZ?usp=sharing

  The README itself does not state image counts, classes or the annotation format. — [GitHub xpwu95/LDL](https://github.com/xpwu95/LDL)
- **Size:** 1,457 facial images with 18,983 lesion bounding boxes, all one lesion category ("acne"). — [Decoupled Sequential Detection Head, arXiv 2301.12219](https://arxiv.org/pdf/2301.12219) (snippet-level); [CG-HAF, arXiv 2609.31326](https://arxiv.org/pdf/2609.31326) (snippet-level). The **1,457 figure is confirmed** by several independent papers. One Papers-with-Code entry lists "3,756 images", which conflicts with every other source and looks like an error. — [paperswithcode ACNE04](https://astro.paperswithcode.com/dataset/acne04) (snippet-level)
- **Grading:** 4 ordered grades on the **Hayashi criterion**: Mild / Moderate / Severe / Very Severe (levels 0–3). — [arXiv 2609.31326](https://arxiv.org/pdf/2609.31326) (snippet-level)
- The official training code confirms the grade bins first-hand:
  - `NUM_CLASSES = 4`
  - lesion-count bins: ≤5, 6–20, 21–50, >50

  These match the Hayashi thresholds. — [raw train.py](https://raw.githubusercontent.com/xpwu95/LDL/master/code/train.py)
- **Capture:** photos were taken with digital cameras at about **70° from the frontal view**, following the Hayashi criterion. Severity grades come from a half-face photo, and dermatologists drew the lesion boxes. — [Acne Detection by Ensemble Neural Networks, PMC9505228](https://pmc.ncbi.nlm.nih.gov/articles/PMC9505228/) (snippet-level); [ScienceDirect S1746809425011553](https://www.sciencedirect.com/science/article/abs/pii/S1746809425011553) (snippet-level)
- So **ACNE04 images are mostly oblique/side half-face views, not frontal full-face selfies.** This matters for domain match with a facial-photo classifier.
- **Annotators:** papers say the authors "invited several experts to manually annotate the lesion bounding boxes and severity grade", and describe the labels as being made "by professional dermatologists". — search summary of citing papers, including [Nature Sci Rep s41598-024-84670-z](https://www.nature.com/articles/s41598-024-84670-z) (snippet-level). Exact annotator count: unverified. The repo has a `doctor-results/` folder and a `test_doctor.py`, which suggests clinician grading was compared against the model. — [GitHub code folder](https://github.com/xpwu95/LDL/tree/master/code)
- **Ethics:** one citing paper says the original authors obtained ethics approval and participant consent. — search summary citing [JPM 15(6):238 systematic review](https://doi.org/10.3390/jpm15060238) (snippet-level; not confirmed in the ICCV paper itself).
- **Annotation format**, verified in the code:
  - The data sits in Pascal-VOC layout: `VOC2007/JPEGImages_300` (images resized to 300 px) and `VOC2007/ImageSets/Main/NNEW_trainval_{0..4}.txt` / `NNEW_test_{0..4}.txt`, giving **5 predefined cross-validation folds**. — [raw train.py](https://raw.githubusercontent.com/xpwu95/LDL/master/code/train.py)
  - Each txt line holds three whitespace-separated fields, `filename label lesion`, where `label` is an int grade (0–3) and `lesion` is an int, the lesion count. — [raw dataset_processing.py](https://raw.githubusercontent.com/xpwu95/LDL/master/code/dataset/dataset_processing.py)
  - The VOC layout implies Pascal-VOC XML box annotations, but the archive itself was not inspected. **Unverified / requires manual inspection.**
- **Per-grade counts are inconsistent across sources (unresolved):**
  - One paper reports 497 / 637 / 186 / 137 for Grades 0–3.
  - Another table gives 493 / 647 / 188 / 129, with a 1,049 / 116 / 292 train/val/test split.
  - A 2026 paper uses a "2,983-image" set, 1,024 / 1,296 / 402 / 261, built by adding auxiliary 1024-px subsets. This is **not** the canonical release.
  - A PLOS ONE paper used a 1,073-image subset regrouped into 3 levels.

  — [arXiv 2610.00294](https://arxiv.org/pdf/2610.00294), [arXiv 2609.31326](https://arxiv.org/pdf/2609.31326), [arXiv 2607.26461](https://arxiv.org/pdf/2607.26461), [PLOS ONE GAN paper](https://journals.plos.org/plosone/article?id=10.1371%2Fjournal.pone.0297958) (all snippet-level)
- **Demographics:** the images come from Chinese patients (the authors are Chinese institutions). Skin-tone and age metadata are not provided in any source found. Patient IDs are not documented, which is a risk for patient-level split leakage. Both points are unverified.
- **Mirrors:**
  - Hugging Face [Layered-Labs/ACNE04](https://huggingface.co/datasets/Layered-Labs/ACNE04) has 1,457 images with severity, lesion-count and bbox fields and licence metadata "other". A search summary notes that "some mirrors are incomplete". (snippet-level)
  - Hugging Face [rashikhutwad14/ACNE04](https://huggingface.co/datasets/rashikhutwad14/ACNE04) (snippet-level)
  - Kaggle [manuelhettich/acne04](https://www.kaggle.com/datasets/manuelhettich/acne04) (title only)
  - More than 10 Roboflow "acne04" projects (see Q3).

**B. ACNE04-v2 (AcneAI / MICCAI 2024)**
- Read directly from the repo:
  - 1,204 images and 32,443 lesion annotations.
  - New labels on a **subset of ACNE04**, made after removing low-quality images.
  - Each lesion is recorded as a centre point plus radius in `Acne04-v2_annotations.json` ("inspired from the COCO annotations format"). Its fields are:
    - `images`: `id`, `file_name`, `height`, `width`
    - `annotations`: `id`, `image_id`, `coordinates`, `radius`
    - `info`: `version`, `description`, `year`, `contributors`
  - Annotators are described only as "our experts".
  - **No licence stated. No severity grade labels.** The images are not redistributed, so the user needs the original ACNE04 download.

  — [GitHub AIpourlapeau/acne04v2](https://github.com/AIpourlapeau/acne04v2); paper: [AcneAI, MICCAI 2024](https://papers.miccai.org/miccai-2024/paper/2216_paper.pdf)

**C. AcneSCU (Sichuan University; Zhang et al., "Learning High-quality Proposals for Acne Detection", arXiv 2207.03674, 2022/2023)**
- 276 facial images captured with a **VISIA** complexion analysis system, with 31,777 instance-segmentation annotations across **10 lesion categories**: open/closed comedones, papules, pustules, nodules, atrophic/hypertrophic scars and others. Dermatologists labelled and verified the images. — [arXiv 2207.03674](https://arxiv.org/pdf/2207.03674); [ar5iv](https://ar5iv.labs.arxiv.org/html/2207.03674) (snippet-level)
- A review notes it covers **only Han Chinese patients**. — search summary of [JPM systematic review](https://doi.org/10.3390/jpm15060238) (snippet-level)
- **Access (read directly from the repo):** no download link. The user must contact the authors at jiangxian@scu.edu.cn. Use is non-commercial only, and commercial use needs the authors' permission. The repo code is Apache-2.0, but there is no statement that this covers the data. — [GitHub pingguokiller/acnedetection](https://github.com/pingguokiller/acnedetection)
- "ACNE-DET" in [arXiv 2301.12219](https://arxiv.org/pdf/2301.12219) reports the same 276 images and 31,777 instances, so it is probably the same data under a different name. **Unverified.**
- An MIT-licensed Roboflow "ACNESCU" upload exists with an empty description and only a few classes. Its provenance is unclear and it may be partial. — [Roboflow detect-4fwbi/acnescu](https://universe.roboflow.com/detect-4fwbi/acnescu) (snippet-level)
- There are **no image-level severity grades** (lesion-level only). Image-level "acne present" can be inferred.

**D. Microsoft × Nestlé Skin Health selfie acne dataset: NOT public**
- 4,700 selfie images labelled into 5 IGA-like categories (1-Clear, 2-Almost Clear, 3-Mild, 4-Moderate, 5-Severe). The repo says: "As the acne images in this work cannot be shared", and it ships only a Bing demo image. It has no licence and was archived on 22 July 2024. — [GitHub microsoft/nestle-acne-assessment](https://github.com/microsoft/nestle-acne-assessment) (read directly)
- The paper says 11 internal dermatologists labelled the images, and a dermatologist picked a 230-image "golden" test set. — [arXiv 1907.07901](https://arxiv.org/pdf/1907.07901); [Microsoft dev blog](https://devblogs.microsoft.com/cse/2019/02/05/assessing-the-severity-of-acne-via-cell-phone-selfie-images-using-a-deep-learning-model/) (snippet-level)

**E. Kaggle datasets (all snippet-level; kaggle.com was unreachable for first-hand checks)**

| Kaggle dataset | URL | What the snippet says | Licence (per snippet) | Provenance flag |
|---|---|---|---|---|
| "Acne Recognition Dataset, 220 people" (tapakah68, TrainingData) | https://www.kaggle.com/datasets/tapakah68/skin-problems-34-on-the-iga-scale | 686 selfie photos; people with IGA stage 3–4; "228 people … took 3 selfies" (title says 220); described as "just an example of the data", with the full set sold by TrainingData | not captured; **commercial sample** | Commercial vendor; also resold on gts.ai |
| "Acne Dataset Image" (tiswan14) | https://www.kaggle.com/datasets/tiswan14/acne-dataset-image | 5 lesion types (Blackheads, Whiteheads, Papules, Pustules, Cysts); train/valid/test folders; count not shown | Apache 2.0 (per snippet) | Image origin not stated; likely a web-scrape or Roboflow export. **Unverified** |
| "Acne dataset" (nayanchaure) | https://www.kaggle.com/datasets/nayanchaure/acne-dataset | about 1,800 images (1,833 files) | "Unknown" | Unknown origin |
| "Acne \| Computer Vision" (imtkaggleteam) | https://www.kaggle.com/datasets/imtkaggleteam/acne-computer-vision | 2,436 images; classes Acne/Pimple/Spots, later Mole1/Mole2/Scar | CC BY 4.0 (per snippet) | Looks like a Roboflow re-export. **Unverified** |
| "ACNE04" (manuelhettich) | https://www.kaggle.com/datasets/manuelhettich/acne04 | title only | not captured | **Re-upload of ACNE04** |
| "Acne detection for YOLOv8" (cubeai) | https://www.kaggle.com/datasets/cubeai/acne-detection-for-yolov8 | title only | not captured | Likely a Roboflow export |
| "Facial Skin (Acne, Pigmentation, Pores, Wrinkles)" (shijo96john) | https://www.kaggle.com/datasets/shijo96john/facial-skin-acne-pigmentation-pores-wrinkles | title only | not captured | Unknown |
| "Skin Disease Classification Dataset" (trainingdatapro: acne, redness, eye bags) | https://www.kaggle.com/datasets/trainingdatapro/skin-defects-acne-redness-and-bags-under-the-eyes | title only | not captured | Commercial vendor sample |
| "DeepLearning Ensemble for Automated Acne Detection" (asmrgaming) | https://www.kaggle.com/datasets/asmrgaming/deeplearning-ensemble-for-automated-acne-detection | title only | not captured | Unknown |
| 6-disease skin set (acne, cancer, eczema, keratosis, milia, rosacea; 399 images per class, 2,394 total) | via [hyper.ai mirror](https://hyper.ai/en/datasets/33805) | balanced 399/class | not captured | Source not stated. Likely DermNet-derived. **Unverified** |

- A review mentions a Kaggle set "derived from DermNet" with 4,673 annotated facial images across 5 acne lesion classes. — search summary of [JPM systematic review](https://doi.org/10.3390/jpm15060238) (snippet-level; exact Kaggle URL not identified)
- The commonly cited "Acne and Rosacea Photos" class name comes from the **DermNet 23-class Kaggle dataset**. DermNet NZ states it owns or licenses copyright in its images and charges fees for commercial use and for its curated dataset. — [DermNet image licence](https://dermnetnz.org/image-licence); [DermNet dataset page](https://dermnetnz.org/dermatology-image-dataset) (snippet-level). Many images in that class are close-ups of body sites, not faces.

**F. Roboflow Universe (all snippet-level)**
- There are more than 10 projects named "acne04", many listing CC BY 4.0. Examples:
  - [acnow/acne04-rro3y](https://universe.roboflow.com/acnow/acne04-rro3y)
  - [andrei-dore-5lz05/acne04](https://universe.roboflow.com/andrei-dore-5lz05/acne04)
  - [ren-svhmk/acne04-ck2om-8m1zq](https://universe.roboflow.com/ren-svhmk/acne04-ck2om-8m1zq)
  - [detection-used/acne04-lc88b](https://universe.roboflow.com/detection-used/acne04-lc88b)
  - [acne-vulgaris-detection/acne04-detection](https://universe.roboflow.com/acne-vulgaris-detection/acne04-detection)
  - [umer-jjskc/acne04_4.0_1234](https://universe.roboflow.com/umer-jjskc/acne04_4.0_1234)
  - [john-hr2ni/acne04v2-stats-model](https://universe.roboflow.com/john-hr2ni/acne04v2-stats-model)
  - [muhammad-suzaki-zahran/dermnetnz---acne04](https://universe.roboflow.com/muhammad-suzaki-zahran/dermnetnz---acne04), which mixes DermNet NZ and ACNE04
- Some acne04 projects carry relabelled lesion classes (cyst, "fore", nodule, papule, pustule, whitehead, blackhead) that do not exist in the original ACNE04. These are user re-annotations.
- Lesion-type projects include:
  - [east-west-university-dhaka-bangladesh/classify-acne-types](https://universe.roboflow.com/east-west-university-dhaka-bangladesh/classify-acne-types): 6 classes, no description
  - [rungroj/acne5](https://universe.roboflow.com/rungroj/acne5)
  - [skintone-hznje/acne-type2](https://universe.roboflow.com/skintone-hznje/acne-type2)
  - [acne-training-9ct8c/acne-training](https://universe.roboflow.com/acne-training-9ct8c/acne-training)
  - [eps-workspace/acne-type-classification-q8fqv](https://universe.roboflow.com/eps-workspace/acne-type-classification-q8fqv): "Public Domain"
  - [acne-severity/acne-detection-yolo](https://universe.roboflow.com/acne-severity/acne-detection-yolo)
  - [facial-skin-dataset/acne-detection-vvyk9](https://universe.roboflow.com/facial-skin-dataset/acne-detection-vvyk9)
  - [facial-skin-dataset/face-skin-diseases](https://universe.roboflow.com/facial-skin-dataset/face-skin-diseases)
  - [ikai/rosacea-2-adhaf](https://universe.roboflow.com/ikai/rosacea-2-adhaf), a rosacea project that could serve as a negative or other class

**G. Hugging Face**
- The only acne-specific *datasets* found are ACNE04 mirrors: [Layered-Labs/ACNE04](https://huggingface.co/datasets/Layered-Labs/ACNE04) and [rashikhutwad14/ACNE04](https://huggingface.co/datasets/rashikhutwad14/ACNE04).
- The other acne repos are models, not datasets, for example:
  - [will702/acne-cv-models](https://huggingface.co/will702/acne-cv-models), trained on an ACNE04 subset
  - [imfarzanansari/skintelligent-acne](https://huggingface.co/imfarzanansari/skintelligent-acne)
  - [naamalia23/acne-severity-classification](https://huggingface.co/naamalia23/acne-severity-classification)
  - DermNet mirrors such as [WahajRaza/Dermnet](https://huggingface.co/datasets/WahajRaza/Dermnet) and [rkdeva/Dermnet-Test-4](https://huggingface.co/datasets/rkdeva/Dermnet-Test-4)

  (snippet-level)

**H. Mendeley Data, Zenodo and Figshare (snippet-level)**
- [Mendeley 6sjcrtg54p, "Multi-Class Skin Disease Image Dataset with Severity Levels"](https://data.mendeley.com/datasets/6sjcrtg54p/1) (Feb 2026): acne and eczema images with mild/moderate/severe levels, plus normal and "Xyz" classes. Whether the images are facial, and who labelled them, is not stated. **Unverified.**
- [Mendeley 3hckgznc67, "Skin Disease Classification Dataset"](https://data.mendeley.com/datasets/3hckgznc67/1) (2024): acne, vitiligo, hyperpigmentation, nail psoriasis and SJS-TEN. No severity labels.
- Other Mendeley sets with an acne class: [9spyh3n2nc](https://data.mendeley.com/datasets/9spyh3n2nc/1), [9ggd3shdr7 SkinDiseaseBD](https://data.mendeley.com/datasets/9ggd3shdr7/3) and [h46rm5592c](https://data.mendeley.com/datasets/h46rm5592c). Licence and facial content are unverified. One supplementary acne set on Mendeley is reported as CC BY-NC 3.0, and two others as "strictly for academic and research purposes".
- [Zenodo record 19845729](https://zenodo.org/records/19845729) (28 Apr 2026): facial images labelled for redness, acne and dark circles. Licence and count were not captured. **Requires manual inspection**; this is a promising lead.
- [Figshare, Adis](https://adisjournals.figshare.com/articles/media/Construction_and_Evaluation_of_A_Deep_Learning_Model_for_Assessing_Acne_Vulgaris_Using_Clinical_Images/14464815): media for a 2021 Dermatology and Therapy paper under CC-BY-NC wording. It appears to be a video abstract, not a dataset.

**I. Paper-only or private clinical acne datasets (not downloadable as far as found)**
- A Japanese study used 349 standardised facial images with IGA scores. — [PMC12511646 / Cureus 10.7759/cureus.91944](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC12511646/) (snippet-level; availability unknown)
- A model for a Chinese population was evaluated in online and offline healthcare settings. — [Sci Rep s41598-024-84670-z](https://www.nature.com/articles/s41598-024-84670-z) (availability not stated in snippets)
- The ALADIN acne lesion-density tool. — [Skin Health & Disease vzag062](https://doi.org/10.1093/skinhd/vzag062) (availability unknown)
- A Seoul internal cohort (Canon EOS 550D / Nikon D7100) appears in VL-AcneSeg. — [arXiv 2609.34472](https://arxiv.org/pdf/2609.34472) (internal)
- A GAN paper generates *synthetic* anonymised acne faces because real ones are hard to share. This is excluded by the brief (synthetic), but it is evidence of how scarce real data is. — [arXiv 2211.04214](https://arxiv.org/pdf/2211.04214)

### Inferences
- ACNE04 is the only sizeable, freely downloadable, expert-graded acne facial-photo set found. In practice it is the backbone of the "acne" class.
- Its oblique half-face, clinical-camera capture differs from frontal smartphone selfies. Expect domain shift: augment with crops and rotation, and validate on frontal images.
- ACNE04 has 18,983 lesion boxes, so even "Mild" (level 0, 0–5 lesions) images contain acne. A level-0 image can still have 1–5 lesions, so it is **not** "clear skin". All ACNE04 images should be labelled "acne". None should go into the "no target condition" class.
- AcneSCU is high quality but small (276 images), single-ethnicity and access-gated. It suits a held-out external test set better than training, if the authors grant access.
- ACNE04 images likely include several photos per patient (left and right half-face). Without patient IDs, random image-level splits can leak across train and test. Use the official 5-fold txt splits as given, or group near-duplicates before splitting. This is an inference; how the official folds were built is unknown.

### Gaps
- ACNE04 needs first-hand confirmation of: exact per-grade counts (sources conflict); number of annotators and their credentials; camera model and resolution of the originals; patient count and IDs; ethics statement. arxiv.org, thecvf.com and Cardiff ORCA were unreachable from this sandbox.
- The exact field names inside the ACNE04 archive (VOC XML tags and txt files) were not inspected. Only the code's parser was read.
- No first-hand check was possible of any Kaggle, Roboflow or Hugging Face page for licence, counts or provenance.
- No sources were found for the names "ACNE8M", "Acne-RBO", "AcneDGNet", "NNEW/Xiangya acne dataset" or "Acne Dataset in the Wild/AcneDet". "NNEW" appears only as a filename prefix in the ACNE04 code (`NNEW_trainval_*.txt`). It is not a separate public dataset as far as found. ACNE-DET appears to be AcneSCU under another name (unverified).
- No IGA-graded, dermatologist-labelled, freely downloadable frontal-selfie acne dataset was found.

## Q2. Licences, redistribution, commercial restrictions and consent

### Takeaway
No acne dataset found carries a clean, formal open licence from its original creators. ACNE04 is "free for academic usage" by README note only. AcneSCU is non-commercial, on request. ACNE04-v2 states no licence. The Microsoft/Nestlé data is private. The CC BY 4.0, Apache-2.0 and MIT tags on Roboflow and Kaggle re-uploads are set by the uploaders and do not override the original owners' terms.

### Cited Findings
- **ACNE04:** the README's only terms are "ATTN: This work is free for academic usage. For other purposes, please contact Xiaoping Wu" (xpwu95@163.com). There is no formal licence file in the README, and no explicit redistribution clause. — [GitHub xpwu95/LDL](https://github.com/xpwu95/LDL)
- **ACNE04 Hugging Face mirror:** licence metadata is "other" (https://choosealicense.com/licenses/other/). — [Layered-Labs/ACNE04](https://huggingface.co/datasets/Layered-Labs/ACNE04) (snippet-level)
- **ACNE04-v2:** "Licence: Not stated on the page." — [GitHub AIpourlapeau/acne04v2](https://github.com/AIpourlapeau/acne04v2)
- **AcneSCU:** non-commercial use only. Commercial use needs permission. Access is by e-mail to jiangxian@scu.edu.cn. The code is Apache-2.0. — [GitHub pingguokiller/acnedetection](https://github.com/pingguokiller/acnedetection)
- **Microsoft/Nestlé:** "the acne images in this work cannot be shared". No licence. — [GitHub microsoft/nestle-acne-assessment](https://github.com/microsoft/nestle-acne-assessment)
- **Uploader-asserted licences (snippet-level):**
  - Roboflow "acne04" projects list CC BY 4.0. — [acnow/acne04-rro3y](https://universe.roboflow.com/acnow/acne04-rro3y)
  - Roboflow ACNESCU lists MIT. — [detect-4fwbi/acnescu](https://universe.roboflow.com/detect-4fwbi/acnescu)
  - Kaggle tiswan14 lists Apache 2.0 with requested attribution "Acne Dataset Image by Tiswan".
  - Kaggle imtkaggleteam lists CC BY 4.0.
  - Kaggle nayanchaure lists "Unknown".
- **TrainingData/tapakah68:** the Kaggle page is a free *sample* of a commercial product ("This is just an example of the data"). — [Kaggle tapakah68](https://www.kaggle.com/datasets/tapakah68/skin-problems-34-on-the-iga-scale) (snippet-level)
- **DermNet NZ:** "DermNet is the owner or licensee of copyright in the Images". It charges fees for commercial use and for its dataset. — [DermNet image licence](https://dermnetnz.org/image-licence) (snippet-level)
- **Consent:** one citing review says the ACNE04 authors obtained ethics approval and participant consent. — [JPM 15(6):238](https://doi.org/10.3390/jpm15060238) (snippet-level). Privacy concerns about sharing acne-face images are cited as a major obstacle to public datasets. — same review (snippet-level)

### Inferences
- An academic final-year project fits ACNE04's "free for academic usage" note. A commercial follow-on would need written permission from Xiaoping Wu.
- Redistributing ACNE04 images, for example by publishing the trained dataset split on GitHub or Kaggle, is not explicitly permitted. Share split txt files and download instructions instead.
- CC BY 4.0 on a Roboflow ACNE04 re-upload is likely **invalid licence-laundering**: the uploader cannot grant rights they do not hold. Cite and comply with the original terms.
- These are identifiable face images, so the project should document its GDPR/ethics handling even for academic use, especially if it adds its own photos.

### Gaps
- No formal licence file was checked in the ACNE04 Google Drive folder. It may contain a readme. Requires manual inspection.
- The Zenodo 19845729 and Mendeley 6sjcrtg54p licences were not captured.

## Q3. Are Kaggle / Roboflow / Hugging Face uploads re-uploads of ACNE04 or other sources? (provenance and duplication risk)

### Takeaway
Yes, heavily. There are at least 2 Hugging Face, 1 Kaggle and more than 10 Roboflow copies of ACNE04 (some relabelled with lesion types). There is a Roboflow copy of AcneSCU, a DermNet+ACNE04 merge, and several Kaggle and Roboflow "acne types" sets with no stated source. Combining multiple "different" acne datasets carries a high risk of exact and near-duplicate images, which leaks across train and test.

### Cited Findings
- ACNE04 re-uploads:
  - Kaggle [manuelhettich/acne04](https://www.kaggle.com/datasets/manuelhettich/acne04)
  - Hugging Face [Layered-Labs/ACNE04](https://huggingface.co/datasets/Layered-Labs/ACNE04) and [rashikhutwad14/ACNE04](https://huggingface.co/datasets/rashikhutwad14/ACNE04)
  - Roboflow: acnow, andrei-dore, ren-svhmk, detection-used, acne-vulgaris-detection, acnowdataset, acne-gchua, pop-ohsln, and umer-jjskc (several variants)

  — search results listed in Q1-F (snippet-level)
- One search summary notes "Some mirrors are incomplete, so the original release is worth checking". — [Layered-Labs/ACNE04](https://huggingface.co/datasets/Layered-Labs/ACNE04) (snippet-level)
- Some Roboflow acne04 projects list lesion classes such as cyst, fore, nodule, papule and pustule. These are not in the original single-class ACNE04, so they are user re-annotations. — [Roboflow search results](https://universe.roboflow.com/acnow/acne04-rro3y) (snippet-level)
- The DermNetNZ + ACNE04 merged Roboflow project combines two sources. — [muhammad-suzaki-zahran/dermnetnz---acne04](https://universe.roboflow.com/muhammad-suzaki-zahran/dermnetnz---acne04) (snippet-level)
- ACNE04-v2 is a relabelled ACNE04 subset (1,204 of 1,457 images). — [GitHub acne04v2](https://github.com/AIpourlapeau/acne04v2). A Roboflow copy also exists: [john-hr2ni/acne04v2-stats-model](https://universe.roboflow.com/john-hr2ni/acne04v2-stats-model) (snippet-level)
- The "2,983-image ACNE04" used in a 2026 paper adds auxiliary 1024-px subsets, which are likely the same photos at different resolutions. Treat it as a duplication hazard. — [arXiv 2607.26461](https://arxiv.org/pdf/2607.26461) (snippet-level)
- The Kaggle TrainingData IGA sample is re-listed on gts.ai as "sourced from Kaggle". — [gts.ai](https://gts.ai/dataset-download/acne-recognition-dataset) (snippet-level)
- A review mentions a Kaggle acne-lesion set "derived from DermNet". DermNet-style class names ("Acne and Rosacea Photos") recur across Hugging Face and Roboflow projects. — [JPM review](https://doi.org/10.3390/jpm15060238); [hyper.ai 33805](https://hyper.ai/en/datasets/33805) (snippet-level)

### Inferences
- Before merging sources, run perceptual-hash (pHash/dHash) and embedding-similarity deduplication across all candidate sets: ACNE04, any Roboflow or Kaggle acne sets, and DermNet-derived sets. Do this before any train/val/test split.
- Prefer the **official ACNE04 Google Drive/Baidu release** over mirrors. That gives the canonical 1,457 images and the official 5-fold splits.
- Kaggle and Roboflow "acne types" sets with no stated source are probably web-scraped images, including stock and DermNet. Their effective licence is unknown. Avoid them, or use them only for exploratory work with a documented caveat.

### Gaps
- None of the Roboflow, Kaggle or Hugging Face pages could be opened to confirm image counts, a source statement or an exact licence. All are snippet-level.

## Q4. Which datasets are suitable as the "acne" class in a 5-class facial classifier?

### Takeaway
Use **ACNE04 (official release)** as the core acne class: 1,457 real facial photos, expert-graded, all containing acne, free for academic use. Optionally add **AcneSCU** (on request) as an external test set. Use **ACNE04-v2** only as a cleaner subset filter (its 1,204 retained IDs mark "good quality" images). Exclude or quarantine the Microsoft/Nestlé (private) data, the TrainingData sample (commercial), and Kaggle/Roboflow lesion-type uploads of unknown provenance.

### Cited Findings
- ACNE04 has 1,457 facial images, every one acne-graded (Mild to Very Severe), with lesion boxes. — [arXiv 2301.12219](https://arxiv.org/pdf/2301.12219); [train.py bins](https://raw.githubusercontent.com/xpwu95/LDL/master/code/train.py)
- One paper notes ACNE04 is "suitable only for grading acne in 4 classes … not for acne type classification". — search summary of [arXiv 2503.02835](https://arxiv.org/html/2503.02835v1) (snippet-level)
- AcneSCU has 276 dermatologist-annotated VISIA facial images, non-commercial, on request. — [GitHub pingguokiller/acnedetection](https://github.com/pingguokiller/acnedetection); [arXiv 2207.03674](https://arxiv.org/pdf/2207.03674)
- The Microsoft/Nestlé selfie set is the best domain match (frontal smartphone selfies with IGA labels), but it is not shareable. — [GitHub microsoft/nestle-acne-assessment](https://github.com/microsoft/nestle-acne-assessment)
- The TrainingData IGA selfie sample (686 photos, about 220–228 people, 3 selfies each, IGA 3–4) is a commercial sample. — [Kaggle tapakah68](https://www.kaggle.com/datasets/tapakah68/skin-problems-34-on-the-iga-scale) (snippet-level)

### Inferences
- **Recommended composition for the "acne" class:**
  1. The ACNE04 official release: all 1,457 images labelled "acne". Optionally keep the Hayashi grade as an auxiliary label for stratified sampling.
  2. If access is granted, AcneSCU as a separate external test set. It uses a different device (VISIA), which gives a useful robustness check.
  3. Do not mix in uploads of unknown provenance without dedup and a licence check.
- **Annotator status:** ACNE04 grades and boxes are described as made by dermatologists or experts, so treat them as dermatologist-assigned (secondary sources). AcneSCU is dermatologist-labelled and verified (secondary source). Kaggle and Roboflow lesion-type sets are uploader or crowd labelled, with unknown expertise.
- **Class-balance risk:** about 1,457 acne images may far outnumber the available rosacea, seborrheic dermatitis or melasma facial photos. Plan for class weighting or capping.
- **Domain-shift risk:** ACNE04 is oblique half-face clinical photography of Chinese patients. The "no target condition" class should not come from a visibly different domain, such as FFHQ frontal selfies. Otherwise the model may learn capture style instead of disease. Consider cropping skin patches or using matched capture conditions.
- **Milia (exploratory):** no milia-specific facial dataset surfaced in this acne search. The only lead is a Kaggle 6-class set (acne, cancer, eczema, keratosis, milia, rosacea; 399 per class) of unverified provenance. — [hyper.ai 33805](https://hyper.ai/en/datasets/33805) (snippet-level)

### Gaps
- No public, freely licensed, frontal-selfie, IGA-graded acne dataset with dermatologist labels was found. If domain match is critical, the project may need its own consented collection, with ethics approval.
- Skin-tone (Fitzpatrick) distribution is undocumented for every acne dataset found. ACNE04 and AcneSCU are likely predominantly East Asian (AcneSCU is explicitly Han Chinese), so fairness on darker skin types cannot be assessed from these sources.
