# Melasma and Milia Facial-Photo Datasets for DERM-AI (as of December 2026)

How these notes were gathered: the research session could reach GitHub (raw files), the public SCIN Google Cloud Storage bucket, and a web search engine. It could not open Kaggle, Roboflow, Hugging Face, Mendeley Data, Zenodo, Figshare, Springer, Taylor & Francis/Dovepress or PMC pages, because the proxy blocked them. So:
- **[VERIFIED-DATA]** means I downloaded and counted the files myself (Fitzpatrick17k CSV, SCIN label/case CSVs, an SD-198 class-list file on GitHub).
- **[SNIPPET]** means the facts come only from search-engine summaries of the page. Image counts, licences and URLs marked this way need a manual check in a browser before anyone relies on them.
- No URL below was invented. Each one came from a search result or from a file I fetched.

---

## Q1. Are there dedicated MELASMA facial-photo datasets (papers, Kaggle, Roboflow, HF, Mendeley, Zenodo, Figshare)?

### Takeaway
No large, openly licensed melasma dataset made by dermatologists from clinical facial photos was found. The large clinical sets (8,010 VISIA images in China; 1,368 MASI-graded images in Wuhan; 501 segmentation images; 432 images of five facial pigmented lesions in Japan) are private. At best they are "on request". What can be downloaded is a group of small Roboflow Universe projects with unknown or student annotators, plus a partial figshare release of the 716-image MEMI-DS segmentation benchmark. These are the only routes to melasma data that need no paperwork.

### Cited Findings

**A. Academic / clinical melasma datasets (mostly not public)**
- **VISIA melasma classifier (China, Dermatology and Therapy, 2023; DOI 10.1007/s13555-022-00874-z).** 8,010 images from the VISIA facial imaging system, split evenly: 4,005 melasma and 4,005 non-melasma. Binary image-level label. The search summary says "detailed clinical data of patients were not collected due to confidentiality requirements". I found no public download. Data-availability text not verified, because Springer was blocked. — [Springer article](https://link.springer.com/article/10.1007/s13555-022-00874-z) [SNIPPET]; also indexed as [PMC9884721](https://pmc.ncbi.nlm.nih.gov/articles/PMC9884721/) [SNIPPET]
- **MASI severity classifier (Wuhan First Hospital, CCID 2025; "Deep Learning-Based Multiclass Framework for Real-Time Melasma Severity Classification", PubMed 40322508).** 1,368 anonymized facial images of patients clinically diagnosed with melasma at the dermatology outpatient clinic of Wuhan First Hospital, 1 Jan – 30 Jun 2024. Labels are mild / moderate / severe, derived from MASI scores given by three board-certified dermatologists. Six CNNs were trained, with LRP used for interpretability. Data Sharing Statement not retrieved. — [PubMed 40322508](https://pubmed.ncbi.nlm.nih.gov/40322508/) [SNIPPET]; [Dovepress full text](https://www.dovepress.com/deep-learning-based-multiclass-framework-for-real-time-melasma-severit-peer-reviewed-fulltext-article-CCID) [SNIPPET]; [T&F DOI 10.2147/CCID.S508580](https://www.tandfonline.com/doi/full/10.2147/CCID.S508580) (blocked)
- **HHBSNet melasma segmentation (Wang et al., Frontiers in Physiology, 5 Nov 2025, DOI 10.3389/fphys.2025.1665138).** "Self-constructed dataset comprising 501 practical facial melasma images". A second source calls it "privately collected". No data-availability text was retrieved. Corresponding authors per the snippet: Jing Guo, Tao Jiang. — [Frontiers](https://www.frontiersin.org/journals/physiology/articles/10.3389/fphys.2025.1665138/full) [SNIPPET]; [PMC12626821](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC12626821/) [SNIPPET]
- **MEMI-DS: "A Benchmark Melasma Image Dataset for Image Segmentation" (Springer book chapter, DOI prefix 10.1007/978-981-95-3456-2_29).** 716 melasma images with annotation files. The search summary says "the partial MEMI-DS dataset is publicly available on figshare". I could not find the figshare record itself, so the exact URL, the number of images released, the licence and the annotators are all unverified. — [Springer chapter](https://link.springer.com/chapter/10.1007/978-981-95-3456-2_29) [SNIPPET]
- **Facial pigmented lesion classifier (Yamamoto et al., Cureus 2025, DOI 10.7759/cureus.85428).** 432 high-resolution clinical images across five facial pigmented lesions: melasma, ephelides, acquired dermal melanocytosis (ADM), solar lentigo, and lentigo maligna/LMM. Models were InceptionResNetV2 and DenseNet121 and were compared with 9 board-certified and 11 non-certified dermatologists. Images were captured under controlled conditions. Data-availability text not retrieved. — [PMC12228559](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC12228559/) [SNIPPET]; [EurekAlert news release](https://www.eurekalert.org/news-releases/1089447) [SNIPPET]
- **Photo-based therapy response predictor (Yang et al., Photodermatol Photoimmunol Photomed 2023, PubMed 37306455).** 264 sets of pretreatment VISIA photographs of facial hyperpigmentation, used to train a ResNet50 ensemble (accuracy ≈78.5%, AUC 0.839). A Mendeley Data record exists: DOI 10.17632/4gs3ks89mr.1, published 23 Sep 2022, Kaohsiung Medical University / National Chiao Tung University. Its file contents (images or only tabular results) and its licence were NOT verified. The label is treatment response, not a melasma diagnosis. — [Mendeley 4gs3ks89mr](https://data.mendeley.com/datasets/4gs3ks89mr/1) [SNIPPET]; [PubMed 37306455](https://www.pubmed.gov/37306455/) [SNIPPET]
- **Multimodal melasma diagnosis (ResearchGate, "An Intelligent Diagnostic Model for Melasma Based on Deep Learning and Multimode Image Input").** Combined clinical, dermoscopic and reflectance confocal images. No public data found. — [ResearchGate](https://www.researchgate.net/publication/366650696_An_Intelligent_Diagnostic_Model_for_Melasma_Based_on_Deep_Learning_and_Multimode_Image_Input) [SNIPPET]
- **Mendeley "data of melasma" (DOI 10.17632/jwx2ycm2yb.1, 23 Feb 2026, Ruie Wang, Second Affiliated Hospital of Xi'an Jiaotong University).** The description reads "changes in mMASI scores before and after treatment". This looks like tabular score data, not images (unverified). — [Mendeley jwx2ycm2yb](https://data.mendeley.com/datasets/jwx2ycm2yb/1) [SNIPPET]
- **Mendeley "Dermatological Conditions Image Dataset for Skin Lesion Classification" (DOI 10.17632/9spyh3n2nc.1, 27 Oct 2025; University of North Texas, Daffodil International University, Jagannath University).** Class folders include **Hyperpigmentation**, which mixes melasma and post-inflammatory hyperpigmentation, alongside Acne, Nail psoriasis, SJS-TEN and Vitiligo. JPEG/PNG images in folders by condition. Described as anonymized and for "academic and research purposes". Counts, licence and annotators NOT verified. Melasma is not separated from PIH, so this set cannot supply a clean melasma label. — [Mendeley 9spyh3n2nc](https://data.mendeley.com/datasets/9spyh3n2nc) [SNIPPET]

**B. Roboflow Universe melasma projects (downloadable; check provenance)**
- `project-21nwz/melasma-detection-dmnhr`: classification, **CC BY 4.0**, 2025 citation record, no description published. — [link](https://universe.roboflow.com/project-21nwz/melasma-detection-dmnhr) [SNIPPET]
- `melasma-ne9vc/melasma-segmentation-z3raq`: segmentation, dataset version `/4` = **1,405 images**, updated 31 Dec 2025, RF-DETR-Seg model. One summary called it MIT-licensed and another showed no licence field, so the licence is **unverified/conflicting**. — [link](https://universe.roboflow.com/melasma-ne9vc/melasma-segmentation-z3raq) [SNIPPET]
- `artificial-future-technology/melasma_detection`: object detection, **308 images / 791 annotations** (per the health page). Licence not seen. — [link](https://universe.roboflow.com/artificial-future-technology/melasma_detection); [health page](https://universe.roboflow.com/artificial-future-technology/melasma_detection/health) [SNIPPET]
- `testing-jn6rc/melasma_skripsi`: single class "melasma", "updated 3 years ago", 950 views / 61 downloads. "Skripsi" is Indonesian for an undergraduate thesis, so the annotator is most likely a student. — [link](https://universe.roboflow.com/testing-jn6rc/melasma_skripsi) [SNIPPET]
- `task-wivjr/melasma-detection`: 2023, reported as **CC BY 4.0**. — [link](https://universe.roboflow.com/task-wivjr/melasma-detection) [SNIPPET]
- `umm-alqura-ac9k1/melasma-iik5r` (likely Umm Al-Qura University, KSA) and `eczema-dataset/melasma-zi8ud`: little metadata. — [umm-alqura](https://universe.roboflow.com/umm-alqura-ac9k1/melasma-iik5r); [eczema-dataset](https://universe.roboflow.com/eczema-dataset/melasma-zi8ud) [SNIPPET]
- Multi-class sets containing melasma: `ycphacks24bullets/facial-skin-x1pye` ("Facial Skin", reported MIT licence, includes a "melasma" class; size unknown); `frankie-swigb/dataset-okvjb` and `ellie-zscqn/h-dataset` (contain a merged **"melasma-nevus"** class, so they are not usable as a clean melasma label); `shehneel-khan/dark-spot` and `aaa-smeo4/dark-spots-g2nd1-mdfgv-tgt7p` (dark spots, CC BY 4.0, cited by a GitHub U-Net project). — [facial-skin](https://universe.roboflow.com/ycphacks24bullets/facial-skin-x1pye); [dataset-okvjb](https://universe.roboflow.com/frankie-swigb/dataset-okvjb); [h-dataset](https://universe.roboflow.com/ellie-zscqn/h-dataset); [dark-spot](https://universe.roboflow.com/shehneel-khan/dark-spot) [SNIPPET]; [dark-spots CC BY 4.0 citation in GitHub README](https://github.com/yzc0000/u-net-dark-spots-melasma-segmentation) [VERIFIED README]
- **Warning, AI images on Roboflow:** projects named `skin-project-version-30/real-skin-data` and `skin-project-version-30/ai-skin-data` appear in melasma searches. The "AI skin data" name suggests synthetic images, which the project must exclude. — [real-skin-data](https://universe.roboflow.com/skin-project-version-30/real-skin-data); [ai-skin-data](https://universe.roboflow.com/skin-project-version-30/ai-skin-data) [SNIPPET]

**C. GitHub (code only, no data released)**
- `yzc0000/u-net-dark-spots-melasma-segmentation`: U-Net for "dark spots and melasma-like pigmentation in facial images". The README says "manual annotation of more than 5,000 images" and that "the annotated training data are not distributed with the repository". Example images come from a Roboflow dark-spots set under CC BY 4.0. — [GitHub](https://github.com/yzc0000/u-net-dark-spots-melasma-segmentation) [VERIFIED README]
- `Ganesh-153087/melasma-detection` (DermaScan AI, ResNet-18 + XGBoost): ships no data. The README tells users to get data from "[Roboflow Universe](https://universe.roboflow.com/search?q=melasma) (check each dataset's licence)", with folders `data/train/melasma/` and `data/train/normal/`. — [GitHub](https://github.com/Ganesh-153087/melasma-detection) [VERIFIED README]
- `JiyaYUN/MARS-Melasma-Seg` (U-Mamba melasma segmentation) and `wu1sheng/melasma_segmentation`: the README gives no data source or has no README. — [MARS](https://github.com/JiyaYUN/MARS-Melasma-Seg) [VERIFIED README]

**D. Kaggle / Hugging Face / commercial**
- Search found **no Kaggle dataset dedicated to melasma**. Kaggle itself was blocked, so this is a negative search result, not proof that none exists. — [search result summary, no URL]
- Search found **no Hugging Face dataset dedicated to melasma**. — (negative search result)
- UniData "Facial skin condition dataset": 1,200+ facial images of 400 people, multiple poses, mixed skin tones, labelled with ID/gender/age/ethnicity. **Commercial: buy on request.** The GitHub/HF copies are limited previews; the HF card is reportedly CC BY-NC-ND 4.0. I did not confirm whether melasma is a label. — [GitHub preview](https://github.com/UniData-pro/facial-skin-condition-dataset) [VERIFIED README]; [HF card](https://huggingface.co/datasets/UniDataPro/facial-skin-condition-dataset/blob/main/README.md) [SNIPPET]
- Nexdata "Human_Facial_Skin_Defects_Data" on HF: commercial vendor sample, contents unknown. — [HF](https://huggingface.co/datasets/Nexdata/Human_Facial_Skin_Defects_Data/tree/refs%2Fconvert%2Fparquet) [SNIPPET]

**E. Melasma papers stating "data available on request" (pattern seen)**
- A Dovepress/CCID melasma trial (tranexamic acid essence) states that de-identified participant data "will be made available upon request" and that applicants must sign a data access agreement. Other CCID melasma papers say raw data are available by contacting the corresponding author. These are trial papers, not image datasets, but they show the usual route in this journal. — [Dovepress TXA essence trial](https://www.dovepress.com/article/download/95056) [SNIPPET]

### Inferences
- The best data clinically (MASI grades from dermatologists, Wuhan n=1,368; VISIA n=8,010) can only be reached by emailing the authors and probably signing a DUA. For a final-year project, the realistic order is: (1) request access from the MEMI-DS, Wuhan CCID and HHBSNet authors; (2) in the meantime use 1–3 Roboflow melasma sets after manual QC; (3) add the small labelled melasma subsets from SCIN and SD-198 (Q2).
- Roboflow melasma projects have unknown annotators and likely overlapping or web-scraped images. They should be treated as **"researcher/unknown-labelled"**, de-duplicated against each other (for example with perceptual hashing), and checked for AI-generated images before use.
- VISIA images are standardized cross-polarized/UV captures. A model trained mostly on them may not transfer well to selfie-style phone photos, which matters for a MobileNetV3 deployment.

### Gaps
- MEMI-DS figshare URL, the number of images released, licence and annotators: not found or verified.
- The exact Data Availability statements of the VISIA (s13555-022-00874-z), Wuhan CCID (S508580), HHBSNet (fphys.2025.1665138) and Cureus (85428) papers were not retrieved, because the publisher hosts were blocked. They need a manual check.
- Licences, image counts and annotator identity for most Roboflow melasma projects are unverified, and the licence of `melasma-segmentation-z3raq` is conflicting.
- No search found melasma image datasets from Brazil or Korea, or anything named "MelasmaNet" or "Facial hyperpigmentation dataset". This is a gap in the evidence, not proof that none exist.
- Kaggle could not be browsed directly, so a Kaggle melasma set may exist that search engines do not index.

---

## Q2. Melasma labelled subsets inside large dermatology collections

### Takeaway
**Fitzpatrick17k has no "melasma" label (0 images).** SD-198 does include a "Melasma" class, but its per-class count is unverified. **SCIN has only 5 cases with "Melasma" in the dermatologist label, 4 of them with Melasma as the top label.** In DermNet-derived sets, melasma sits inside the broad "Light Diseases and Disorders of Pigmentation" folder rather than its own class. Together the large collections provide only a few dozen melasma photos.

### Cited Findings
- **Fitzpatrick17k [VERIFIED-DATA].** I downloaded `fitzpatrick17k.csv` (16,577 rows). Columns: `md5hash, fitzpatrick_scale, fitzpatrick_centaur, label, nine_partition_label, three_partition_label, qc, url, url_alphanum`. **There is no row with `label == "melasma"`.** The pigmentation-related labels present are `drug induced pigmentary changes`, `urticaria pigmentosa`, `incontinentia pigmenti`, `xeroderma pigmentosum` and the melanoma labels. Images come from the DermaAmin and Atlas Dermatologico atlases. Fitzpatrick type was labelled by Scale AI and Centaur Labs annotators; the diagnosis labels come from the atlases. Licence: **CC BY-NC-SA 3.0**. Access: either download from the `url` column (some links are broken) or fill in a Google Form to get all images (https://forms.gle/4fS35Kg8x9pkG2Bn9). — [Fitzpatrick17k repo/README](https://github.com/mattgroh/fitzpatrick17k); [CSV](https://github.com/mattgroh/fitzpatrick17k/blob/main/fitzpatrick17k.csv)
- **SD-198 [VERIFIED class name via third-party file].** A 198-line class list on GitHub (`lucasxlu/XCloud/cv/classes.txt`) has class **117 "Melasma"** and **119 "Milia"**. An independent copy (`Mishaliii/dermotology-analyze-supporter/data/ISD-198/metadata/classes.json`) has the same names at keys "117" and "119". SD-198 overall: about 6,584 clinical images in 198 classes, expert-labelled, from DermQuest (Sun et al., ECCV 2016). **The per-class melasma count, the share of facial images, and the current licence/download status were NOT verified.** DermQuest has since gone offline, and the original download link was not checked. — [XCloud classes.txt](https://raw.githubusercontent.com/lucasxlu/XCloud/master/cv/classes.txt); [ISD-198 classes.json](https://github.com/Mishaliii/dermotology-analyze-supporter/blob/main/data/ISD-198/metadata/classes.json); [Wizwand SD-198 summary](https://www.wizwand.com/dataset/sd-198) [SNIPPET]; [arXiv 1910.13268 (SD-198 skin-tone study)](https://arxiv.org/pdf/1910.13268) [SNIPPET]
- **SCIN (Google, "Skin Condition Image Network") [VERIFIED-DATA].** I downloaded `gs://dx-scin-public-data/dataset/scin_labels.csv` (5,033 cases) and `scin_cases.csv`. The labels field `weighted_skin_condition_label` (a dict of condition → weight from up to three dermatologists) includes **"Melasma" in 5 cases**:
  - Melasma is the **top** label in 4 cases: weights 1.0, 0.67, 0.5, 0.33. The fifth case's top label is "Post-Inflammatory hyperpigmentation", with Melasma at 0.23.
  - `body_parts_head_or_neck == YES` in 4 of 5 cases (one also lists groin/buttocks/leg). One case has no body part recorded.
  - Images per case: 3, 3, 1, 2, 3, about **12 images in total**. Paths are in `image_1_path` to `image_3_path`; shot type is in `image_X_shot_type`.
  - Dermatologist Fitzpatrick types: FST3, FST4, FST4, FST5, one blank.
  - Other SCIN labels found: "Lentigo" in 3 cases and "Hyperpigmentation" in 1.
  - Labels are **dermatologist-assigned** (retrospective, from images plus metadata; the README notes they are not a clinical diagnosis).
  - Licence: **"SCIN Data Use License"**, a custom public licence. Access: public GCS bucket `dx-scin-public-data`, no registration.
  - Contributors are US Google Search users who gave consent; SCIN has 5,000+ contributions and 10,000+ images.
  - — [SCIN GitHub README & LICENSE](https://github.com/google-research-datasets/scin); [arXiv 2402.18545](https://arxiv.org/abs/2402.18545); [Google Research blog](https://research.google/blog/scin-a-new-resource-for-representative-dermatology-images/)
- **DermNet-derived sets (Kaggle/HF mirrors).** These use the DermNet category folder **"Light Diseases and Disorders of Pigmentation"**. An HF mirror's viewer shows files such as milia, Mongolian spot and nevus anemicus under that label, so the folder mixes several conditions. Melasma is not a separate class, and per-image diagnoses would have to be recovered from file names. DermNet images are copyrighted by DermNet. Redistribution of these mirrors is questionable and their licences are unverified. — [HF HemanthKumarK/dermnet viewer](https://huggingface.co/datasets/HemanthKumarK/dermnet/viewer/default/train?p=57); [HF WahajRaza/Dermnet](https://huggingface.co/datasets/WahajRaza/Dermnet) [SNIPPET]
- **Mendeley 9spyh3n2nc.** Melasma is merged into the "Hyperpigmentation" class (see Q1). — [Mendeley 9spyh3n2nc](https://data.mendeley.com/datasets/9spyh3n2nc) [SNIPPET]

### Inferences
- The SCIN melasma subset is tiny (4 top-label cases, about 12 images, mostly head/neck). It is still one of the few sources that is **dermatologist-labelled, consented, publicly licensed and made of phone photos**, which makes it most useful for a **held-out sanity test** rather than for training.
- The SD-198 "Melasma" class is probably in the tens of images, since SD-198 averages about 33 images per class. That estimate is unverified. Facial share needs manual inspection.
- DermNet-based "pigmentation" folders should not be used as a melasma label without image-by-image relabelling.

### Gaps
- SD-198 and SD-260 per-class melasma counts, current download availability and licence: not verified. SD-260 class list not checked.
- **Derm1M**: I could not check whether it has a "melasma" concept or how many images. Unverified.
- PAD-UFES-20, DDI, PASSION, DermaCon-IN: no melasma label confirmed. DermaCon-IN (Indian skin, arXiv 2506.06099) appeared in search results but its melasma count was not checked.
- Facial fraction for SD-198 melasma: requires manual inspection.

---

## Q3. MILIA datasets (dedicated and subsets)

### Takeaway
No dedicated, clinically validated milia dataset was found. **Fitzpatrick17k has 112 "milia" images [VERIFIED]**, which makes it the largest verifiable source. SCIN has 2 cases with Milia as the top label (11 with milia anywhere in the differential). SD-198 has a "Milia" class (count unverified). Several Roboflow acne-detection projects include a "Milia" bounding-box class, and a Kaggle "Skin Conditions Image Dataset" reportedly has a milia folder. Both of those are of unknown or researcher provenance and at high risk of confusing milia with closed comedones (whiteheads).

### Cited Findings
- **Fitzpatrick17k `label == "milia"`: 112 images [VERIFIED-DATA].**
  - Fitzpatrick (`fitzpatrick_scale`) distribution: FST1 = 21, FST2 = 44, FST3 = 26, FST4 = 14, FST5 = 5, FST6 = 1, unknown (−1) = 1. This is heavily weighted to lighter skin.
  - `three_partition_label` = "benign"; `nine_partition_label` = "benign epidermal".
  - Diagnosis labels come from the source atlases (DermaAmin / Atlas Dermatologico; diagnosis by the atlas authors, who are physicians).
  - Licence CC BY-NC-SA 3.0; images via `url` column or the request form.
  - **Facial fraction: requires manual inspection.** There is no body-site column.
  - — [Fitzpatrick17k](https://github.com/mattgroh/fitzpatrick17k)
- **SCIN "Milia" [VERIFIED-DATA].**
  - 11 cases contain "Milia" in `weighted_skin_condition_label`, but it is the top label in only **2** (weights 1.0 and 0.5; both FST5; neither has a body part recorded).
  - In the other 9, milia is a low-weight differential (0.08–0.41) under Eczema, Folliculitis, Acne, Keratosis pilaris or Miliaria.
  - About 5 images belong to the two top-label cases (3 + 2).
  - Licence: SCIN Data Use License.
  - — [SCIN](https://github.com/google-research-datasets/scin)
- **SD-198 class 119 "Milia" [class name VERIFIED via third-party list; count unverified].** — [XCloud classes.txt](https://raw.githubusercontent.com/lucasxlu/XCloud/master/cv/classes.txt)
- **DermNet "Light Diseases and Disorders of Pigmentation" mirrors**: milia files appear inside this mixed folder (the label is the file name, not a class). — [HF HemanthKumarK/dermnet](https://huggingface.co/datasets/HemanthKumarK/dermnet/viewer/default/train?p=57) [SNIPPET]
- **Roboflow Universe projects with a "Milia" class (object detection, facial acne-type sets):**
  - `umm-alqura-ac9k1/skin-problems-detect`: classes Acne-Mild, Blackhead, Milia, cystic, pustular (256 views / 17 downloads, no description). — [link](https://universe.roboflow.com/umm-alqura-ac9k1/skin-problems-detect) [SNIPPET]
  - `datsci/skin_problems_detection-ufw0l`: the same plus Rosacea (6 classes). — [link](https://universe.roboflow.com/datsci/skin_problems_detection-ufw0l) [SNIPPET]
  - `umm-alqura-ac9k1/skin_problems_detection-jf6kj`, `a-afusb/skin_problems_detection` and `aghas-workspace/skin-problems-detection-asp1t`: likely forks of the same set; class lists not confirmed. — [jf6kj](https://universe.roboflow.com/umm-alqura-ac9k1/skin_problems_detection-jf6kj); [a-afusb](https://universe.roboflow.com/a-afusb/skin_problems_detection); [aghas](https://universe.roboflow.com/aghas-workspace/skin-problems-detection-asp1t) [SNIPPET]
  - Image counts, licences and annotators for these: unverified.
- **Kaggle "Skin Conditions Image Dataset" (slug `skin-conditions-image-dataset`, about 273 MB):** reportedly 6 classes (Acne, Carcinoma, Eczema, Keratosis, Milia, Rosacea), 399 images each, 2,394 in total, described as "enhanced images". I saw it only through the hyper.ai mirror, and a second search could confirm only the Rosacea class. "Enhanced" and the perfectly equal class sizes suggest augmentation or web-sourced images. Uploader, licence and provenance unverified. Treat as unknown-labelled. — [hyper.ai mirror (EN)](https://hyper.ai/en/datasets/33805) [SNIPPET]
- **Milia vs. closed comedones:** I found no source in this session that documents this labelling confusion in a dataset. The concern is clinical: both appear as small white papules, which is why many "whitehead" acne datasets may contain milia-like lesions and vice versa. This is an inference, not a cited finding.

### Inferences
- A defensible exploratory milia set would be: Fitzpatrick17k milia (112, after manual face-only filtering), plus SD-198 Milia (if obtainable), plus the 2 SCIN top-label cases. All of these carry atlas or dermatologist diagnoses. Roboflow/Kaggle "milia" boxes should be used only after a dermatologist reviews them, because those annotators are likely students or researchers, and "Milia" sits next to "Acne-Mild/Blackhead" classes where whiteheads could be mislabelled.
- The milia sources lean strongly toward lighter skin (Fitzpatrick17k FST1–3 = 91/112). Performance on FST4–6 will be poorly estimated.
- Keep milia as a separate exploratory head or class, as the project intends. Do not merge it into acne, and do not merge Roboflow "whitehead" labels into milia.

### Gaps
- No dedicated milia dataset found on Kaggle, HF, Mendeley, Zenodo or Figshare. Those sites could not be browsed directly, so this rests on search results only.
- SD-198/SD-260 milia counts; Roboflow milia instance counts and licences; Kaggle Skin Conditions dataset uploader and licence: all unverified.
- Facial share of Fitzpatrick17k milia images: requires manual inspection.

---

## Q4. Per-dataset metadata summary (label format, annotator, licence, access, demographics)

### Takeaway
Only Fitzpatrick17k and SCIN had their metadata fully verified. Everything else needs a browser check. Labels can be traced to dermatologists in SCIN (dermatologist panel), the Wuhan CCID set (3 board-certified dermatologists, MASI) and SD-198 ("expert"). Fitzpatrick17k diagnoses come from the source atlases. Roboflow and Kaggle labels are of unknown origin.

### Cited Findings
| Source | Melasma | Milia | Facial | Label format | Who labelled | Licence | Access | Demographics |
|---|---|---|---|---|---|---|---|---|
| Fitzpatrick17k | 0 | 112 | manual inspection | CSV `label`, `fitzpatrick_scale`, `nine_partition_label`, `three_partition_label`, `qc`, `url` | Diagnosis from atlases; FST by Scale AI / Centaur Labs | CC BY-NC-SA 3.0 | CSV direct; images via URL or Google Form | FST per image; no age/sex — [repo](https://github.com/mattgroh/fitzpatrick17k) |
| SCIN | 5 cases (4 top-label, about 12 imgs) | 11 cases (2 top-label, about 5 imgs) | `body_parts_head_or_neck` flag | `scin_labels.csv`: `weighted_skin_condition_label`, `dermatologist_skin_condition_on_label_name`, `dermatologist_skin_condition_confidence`, `dermatologist_fitzpatrick_skin_type_label_1..3`, `monk_skin_tone_label_us/india`; `scin_cases.csv`: `case_id`, `age_group`, `sex_at_birth`, `fitzpatrick_skin_type` (self-reported), race flags, `body_parts_*`, `image_1..3_path` | Dermatologists (condition, eFST); laypeople (Monk tone) | SCIN Data Use License | Public GCS bucket `dx-scin-public-data`, no registration | Self-reported age, sex, race; eFST; eMST; case_id acts as patient ID — [repo](https://github.com/google-research-datasets/scin) |
| SD-198 | class "Melasma" (n?) | class "Milia" (n?) | unknown | folder per class | "experts" (per summary) | unverified | unverified (DermQuest-derived) | none known — [classes](https://raw.githubusercontent.com/lucasxlu/XCloud/master/cv/classes.txt) |
| VISIA melasma (s13555-022-00874-z) | 4,005 (+4,005 non) | — | yes (VISIA face) | binary | clinical diagnosis (details unverified) | n/a | not public / contact authors | not collected — [Springer](https://link.springer.com/article/10.1007/s13555-022-00874-z) |
| Wuhan CCID 2025 | 1,368 (mild/mod/severe) | — | yes | MASI-derived 3 classes | 3 board-certified dermatologists | n/a | not stated / contact authors | Chinese outpatients — [PubMed](https://pubmed.ncbi.nlm.nih.gov/40322508/) |
| HHBSNet | 501 (segmentation) | — | yes | pixel masks | unverified | n/a | private | — [PMC](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC12626821/) |
| MEMI-DS | 716 (partial on figshare) | — | likely | segmentation annotation files | unverified | unverified | figshare (URL not found) | — [Springer](https://link.springer.com/chapter/10.1007/978-981-95-3456-2_29) |
| Cureus facial pigmented lesions | subset of 432 | — | yes | 5-class (+ bounding boxes per one summary) | unverified | n/a | not stated | Japan — [PMC](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC12228559/) |
| Roboflow melasma sets | 308 to 1,405 per project | — | mostly | Roboflow export (COCO/YOLO/folder) | unknown | CC BY 4.0 (some), MIT (conflicting) | direct download (free account) | none |
| Roboflow "skin problems detect" | — | "Milia" bbox class | yes | bbox | unknown | unverified | direct | none |
| Kaggle Skin Conditions Image Dataset | — | 399 (reported) | unknown | folder per class | unknown | unverified | Kaggle login | none — [hyper.ai](https://hyper.ai/en/datasets/33805) |
| UniData facial skin condition | unconfirmed | unconfirmed | yes (1,200+ face imgs, 400 people) | metadata ID/gender/age/ethnicity | vendor | commercial (preview CC BY-NC-ND 4.0 reported) | purchase | yes — [GitHub](https://github.com/UniData-pro/facial-skin-condition-dataset) |

### Inferences
- For honest reporting in the dissertation, label provenance should be stratified into three tiers: (a) dermatologist-confirmed (SCIN, Wuhan if obtained, SD-198); (b) atlas-diagnosed (Fitzpatrick17k); (c) unknown (Roboflow/Kaggle).

### Gaps
- All Roboflow and Kaggle licence strings in the table need confirmation on the live pages.

---

## Q5. Legitimate access routes when public data is lacking

### Takeaway
The main legitimate routes are: (1) ask the authors of the clinical melasma datasets directly; (2) use public dermatologist-labelled subsets (SCIN, Fitzpatrick17k via its request form); (3) set up a small consented local collection through a supervising dermatologist with ethics approval. Do not scrape atlases such as DermNet.

### Cited Findings
- Fitzpatrick17k has a formal request form for the full image set when URLs are broken. — [Fitzpatrick17k README](https://github.com/mattgroh/fitzpatrick17k)
- SCIN is openly downloadable from a public GCS bucket under the SCIN Data Use License. Its demo notebook (`scin_demo.ipynb`) shows how to access it. — [SCIN README](https://github.com/google-research-datasets/scin)
- Melasma papers in CCID/Dovepress usually say data are available from the corresponding author on reasonable request, sometimes with a data access agreement. — [Dovepress TXA essence trial](https://www.dovepress.com/article/download/95056) [SNIPPET]
- Candidates to contact (emails not collected here):
  - Wuhan First Hospital team (CCID 2025, 1,368 MASI-graded images)
  - HHBSNet authors (Jing Guo / Tao Jiang, Frontiers in Physiology 2025)
  - MEMI-DS chapter authors (full figshare set)
  - Yamamoto et al. (Cureus 2025)
  - Kaohsiung Medical University group (Mendeley 4gs3ks89mr)
  - — sources as cited in Q1.

### Inferences
- A request email should state: the non-commercial academic purpose; that no images will be redistributed; secure storage; deletion after the project; and an offer to cite the authors and share model results. University supervisor or ethics-committee sign-off greatly improves the response rate.
- A local clinical collaboration (for example, consented smartphone photos at a university dermatology clinic, labelled by a dermatologist) is the only route to melasma and milia images in DERM-AI's target domain (phone selfies, local skin tones) with known provenance.

### Gaps
- No response rates or turnaround times for author data requests were found.
