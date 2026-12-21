# Image Datasets for Atopic Dermatitis (Facial Eczema), Seborrheic Dermatitis, Contact Dermatitis and Psoriasis (facial emphasis)

Method note: The Fitzpatrick17k and SCIN counts below were **computed directly by this researcher** (2026-12-21) by downloading the official metadata CSVs:
- `https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv`
- `https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv` and `.../scin_labels.csv`

The scripts were run with Python on those files. They are first-hand computations, not figures quoted from papers. kaggle.com, huggingface.co, roboflow.com, data.mendeley.com, pmc.ncbi.nlm.nih.gov and doaj.org were **blocked in this research session's network**. Claims about datasets hosted there therefore rest on search-engine snippets and secondary papers, and are marked accordingly.

---

## 1. SCIN (Google, 2024): contents, facial filtering, and realistic facial counts per condition

### Takeaway
SCIN is the best open source of **smartphone-style, dermatologist-labelled** images for these four conditions. It also has a usable (self-reported) **head_or_neck** body-site flag. However, once you filter to head/neck, it yields only about **84 eczema, about 85 allergic-contact (plus about 36 other contact-dermatitis), 44 psoriasis and 19 seborrheic-dermatitis images**. That supports evaluation or fine-tuning, but it cannot be a stand-alone training set for facial classes.

### Cited Findings
- **Size, collection and labels.**
  - SCIN has "5,000+ volunteer contributions (10,000+ images)" from US Google Search users through a consented image-donation app.
  - Each case carries dermatologist condition labels, an estimated Fitzpatrick skin type, a layperson-estimated Monk Skin Tone, and self-reported demographics and symptoms. — [SCIN GitHub](https://github.com/google-research-datasets/scin)
- **Paper and DOIs.**
  - Paper: Ward A, et al. "Creating an Empirical Dermatology Dataset Through Crowdsourcing With Web Search Advertisements." *JAMA Netw Open* 2024;7(11):e2446615, DOI 10.1001/jamanetworkopen.2024.46615.
  - Dataset DOI: 10.5281/zenodo.10819503.
  - The paper reports 5,749 submissions, of which 5,631 were genuine dermatological images. — [SCIN GitHub](https://github.com/google-research-datasets/scin)
- **Download.**
  - Files are in the public GCS bucket `dx-scin-public-data`, at https://console.cloud.google.com/storage/browser/dx-scin-public-data.
  - A walkthrough notebook (`scin_demo.ipynb`) and the schema (`dataset_schema.md`) are in the repo. — [SCIN GitHub](https://github.com/google-research-datasets/scin)
  - Verified by this researcher: the CSVs download anonymously over HTTPS (URLs above). Image paths have the form `dataset/images/<id>.png`, so the images are **PNG**. A bulk copy should work with `gsutil -m cp -r gs://dx-scin-public-data/dataset ./scin`; the command is inferred from the bucket layout and was not executed in full. — [scin_cases.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv)
- **Known issues.** The repo lists 15 duplicate images (42 appearances in total), 48 cases marked gradable but with no condition label, and one missing image file. — [SCIN GitHub](https://github.com/google-research-datasets/scin)
- **Labelling scheme.**
  - Up to 3 dermatologists label each case, giving a differential with confidence 1–5 per condition.
  - These are merged into `weighted_skin_condition_label`, a dictionary of condition to weight.
  - Synonyms are mapped to a canonical name; for example, "Nummular eczema" and "Eczematous dermatitis" both map to "Eczema". — [SCIN dataset_schema.md](https://github.com/google-research-datasets/scin/blob/main/dataset_schema.md)
- **Body-site and shot-type fields.**
  - `body_parts_*` columns hold *user-reported* body parts, e.g. `body_parts_head_or_neck`.
  - `image_N_shot_type` takes the values CLOSE_UP, AT_AN_ANGLE or AT_DISTANCE.
  - Source: [SCIN dataset_schema.md](https://github.com/google-research-datasets/scin/blob/main/dataset_schema.md)
  - There is **no separate "face" flag**: head and neck are combined (verified from the CSV header). — [scin_cases.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv)
- **Overall counts (computed from the CSVs).**
  - 5,033 cases and 10,407 image paths.
  - Shot types: CLOSE_UP 5,029, AT_AN_ANGLE 3,015, AT_DISTANCE 2,364.
  - 737 cases report head_or_neck. — [scin_cases.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv)
- **Label names (computed).**
  - SCIN has **no separate "Atopic dermatitis" label**; atopic and other eczemas are collapsed into **"Eczema"**.
  - Relevant canonical labels and the number of cases where they appear anywhere in the differential: Eczema 1,056; Allergic Contact Dermatitis 873; Psoriasis 308; Irritant Contact Dermatitis 249; Acute dermatitis, NOS 124; CD - Contact dermatitis 70; Seborrheic Dermatitis 46; Perioral Dermatitis 26; Inverse psoriasis 2. — [scin_labels.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_labels.csv)
- **Per-condition counts (computed).** The rule: the label is the **top-weighted** label of the case, and the case is flagged head_or_neck.

| SCIN label (top-weighted) | Cases (all sites) | Images (all sites) | Head/neck cases | Head/neck images | Head/neck-only cases | Head/neck cases with weight ≥0.5 |
|---|---|---|---|---|---|---|
| Eczema | 488 | 1,079 | 38 | 84 | 8 | 31 |
| Allergic Contact Dermatitis | 270 | 590 | 34 | 85 | 14 | 27 |
| Irritant Contact Dermatitis | 39 | 72 | 7 | 12 | 2 | 6 |
| CD - Contact dermatitis | 36 | 98 | 7 | 21 | 1 | 2 |
| Psoriasis | 109 | 234 | 22 | 44 | 6 | 10 |
| Seborrheic Dermatitis | 14 | 31 | 8 | 19 | 4 | 7 |
| Perioral Dermatitis (useful facial confounder) | 15 | 35 | 8 | 19 | 7 | 7 |

  Source for all rows: [scin_labels.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_labels.csv) + [scin_cases.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_cases.csv)
- **Grouped contact dermatitis (computed).** Allergic, irritant, "CD - Contact dermatitis" and "Contact dermatitis, NOS" together give **49 head/neck cases**.
- **Skin tone of head/neck subsets (computed, dermatologist eFST label 1).**
  - Eczema: FST1 3, FST2 13, FST3 12, FST4 5, FST5 3, FST6 0.
  - Contact: FST1 6, FST2 20, FST3 13, FST4 4, FST5 3.
  - Psoriasis: FST1 2, FST2 5, FST3 8, FST4 4, FST5 2.
  - Seborrheic dermatitis: FST1 2, FST2 3, FST4 2, FST5 1.
  - Whole dataset: FST1 391, FST2 1,432, FST3 1,332, FST4 719, FST5 359, FST6 69, NA 731.
  - All participants are adults recruited in the US.
  - Source: [scin_labels.csv](https://storage.googleapis.com/dx-scin-public-data/dataset/scin_labels.csv)
- **License.**
  - "SCIN Data Use License" grants a "worldwide, royalty-free, non-sublicensable … non-exclusive, irrevocable license" to reproduce and share the material and adapted material, with an attribution condition.
  - It strictly prohibits any attempt to re-identify data subjects.
  - Grepping the license text found no "non-commercial" clause. — [SCIN LICENSE](https://raw.githubusercontent.com/google-research-datasets/scin/main/LICENSE)

### Inferences
- **How to filter SCIN.** Join `scin_cases.csv` and `scin_labels.csv` on `case_id`. Parse `weighted_skin_condition_label` with `ast.literal_eval`. Keep cases whose argmax label is in the target set, optionally requiring weight ≥0.5 for cleaner labels. Then filter `body_parts_head_or_neck == 'YES'`.
- **"Head_or_neck" is not the same as "face".** The flag is self-reported and multi-select: most matching cases also tick other body parts, and only 8 of 38 eczema cases are head/neck-only. A rendered image may therefore show the neck, scalp or another site. Visual review of each image is required before calling it "facial".
- **Atopic dermatitis vs. eczema.** For the FYP, SCIN cannot separate atopic dermatitis from other eczemas. A class named "Eczema/Atopic dermatitis" is the honest mapping.
- **Mobile relevance.** SCIN is the closest public match to the app's real input: consumer phone photos with varied lighting, distance and backgrounds. The best use is as an **external test set**, or as fine-tuning data mixed with atlas images.
- **Licensing.** The license appears permissive for academic FYP use with attribution. The app must not attempt to re-identify faces.

### Gaps
- The number of dermatologists in the labelling pool, and inter-rater agreement, were not stated on the GitHub page. The JAMA paper text could not be fetched (PMC blocked).
- The share of head_or_neck images that actually show the face, rather than the neck or scalp, can only be established by visually reviewing the images (about 250 images across the four conditions).

---

## 2. Fitzpatrick17k (Groh et al., CVPR 2021): per-class counts, facial filtering, sources, licence, noise

### Takeaway
Fitzpatrick17k has 16,577 atlas images across 114 labels. The relevant classes are: psoriasis 653, allergic contact dermatitis 430, eczema 204 (which includes 52 atopic and 10 eyelid images), seborrheic dermatitis 126, and perioral dermatitis 61. There is **no "atopic dermatitis" label** and **no body-site metadata**. Facial images can only be approximated from source-URL folder names, which yields very few explicitly facial images. Images are distributed as URLs to the DermaAmin and Atlas Dermatologico websites, with known label noise.

### Cited Findings
- **Overview.**
  - 16,577 clinical images from two atlases, DermaAmin and Atlas Dermatologico, covering 114 conditions with 53–653 images per condition.
  - Fitzpatrick skin-type annotations come from Scale AI and Centaur Labs.
  - The `url` column links to the original source, and "some of the links are broken".
  - The authors provide a full image link on request via a form (forms.gle/4fS35Kg8x9pkG2Bn9).
  - Source: [Fitzpatrick17k GitHub](https://github.com/mattgroh/fitzpatrick17k)
- **Licence and papers.**
  - Licence: CC BY-NC-SA 3.0 (non-commercial, share-alike); the listed original image sources are Atlas Dermatologico and DermaAmin.
  - Papers: Groh et al., CVPR 2021, pp. 1820–1828, arXiv 2104.09957; follow-up Groh et al., PACM HCI CSCW2 2022.
  - Source: [Fitzpatrick17k GitHub](https://github.com/mattgroh/fitzpatrick17k)
- **CSV contents (computed).**
  - 16,577 rows and 114 distinct labels.
  - Source domains: dermaamin.com 12,631 and atlasdermatologico.com.br 3,905.
  - Source: [fitzpatrick17k.csv](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv)
- **Per-class counts (computed), with source split and Fitzpatrick distribution.** The `-1` in the FST lists means unknown.

| Fitzpatrick17k label | Images | DermaAmin / Atlas Derm. | FST (-1/1/2/3/4/5/6) | Notes on explicitly facial sub-folders (from URL) |
|---|---|---|---|---|
| psoriasis | 653 | 549 / 104 | 31/113/232/101/91/64/21 | 29 in `psoriasis-scalp`; the largest sub-folder is `psoriasis_nail` (113); no explicit face folder |
| pustular psoriasis | 53 | – | – | – |
| allergic contact dermatitis | 430 | 387 / 43 | 10/106/153/75/62/12/12 | no face-named folder; includes `rhus_dermatitis` 48, `irritant-contact-dermatitis` 28, `patch-testing` 12 |
| eczema | 204 | 202 / 2 | 3/29/87/38/23/13/11 | sub-folders: `eczema` 86, **`eczema_atopic` 52**, **`eczema_eyelids` 10**, `eczema_hand` 12, `hand_eczema` 9 |
| seborrheic dermatitis | 126 | 76 / 50 | 0/27/46/23/22/6/2 | `seborrheic-dermatitis` 74, Atlas 50, **`seborrhoeic-warts` 2 (mislabelled SK)** |
| perioral dermatitis | 61 | – | – | `perioral-dermatitis` 52 (facial by definition), `perianal-dermatitis` 6 (mislabelled) |
| dyshidrotic eczema | 83 | 77 / 6 | – | hands/feet (non-facial) |
| neurodermatitis | 69 | 69 / 0 | – | – |
| seborrheic keratosis (different disease) | 69 | – | – | do NOT merge with seborrheic dermatitis |

  Source for all rows: [fitzpatrick17k.csv](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv)
- **QC column (computed).** The `qc` column is filled for only a small subset, so most images were not dermatologist-QC'd.
  - psoriasis: 637 of 653 have no QC entry (6 "1 Diagnostic", 2 "2 Characteristic", 7 "5 Potentially", 1 "4 Other").
  - allergic contact dermatitis: 415 of 430 have no QC entry.
  - seborrheic dermatitis: 122 of 126 have no QC entry.
  - Source: [fitzpatrick17k.csv](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv)
- **Evidence of label noise (computed from source-URL folder names inside a class).**
  - "allergic contact dermatitis" contains folders named `grovers_disease_transient_acantholytic_dermatosis` (20), `salmon-patches` (6), `paederus_dermatitis` (6) and `allergic-reaction-to-medication` (5).
  - "psoriasis" contains `parapsoriasis-large-plaque` (19).
  - "seborrheic dermatitis" contains `seborrhoeic-warts` (2).
  - "lichen simplex" contains `chicken_pox` (28).
  - Source: [fitzpatrick17k.csv](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv)

### Inferences
- **No facial filter is possible from metadata.** Only DermaAmin folder names hint at site. Explicit facial or head subsets are perioral dermatitis (52), eczema_eyelids (10) and psoriasis-scalp (29, scalp only).
- **Facial share must be estimated by manual or automatic review.** Seborrheic dermatitis is plausibly face- and scalp-heavy, since it is a face/scalp disease. That is an inference, not verified.
- **Reasonable face-detection approach.** Running a face/landmark detector (e.g., MediaPipe Face Detection) over the downloaded images, then manually confirming, is a reasonable way to identify facial images. Expect low yields (likely tens per class), but this is unverified.
- **Licensing for an FYP.**
  - The CC BY-NC-SA licence fits a non-commercial academic project.
  - The underlying images are copyrighted by the atlases, which the CSV only links to.
  - The team should cite the atlases and avoid redistributing images, e.g. inside the app bundle or a public GitHub repo.
- **Atopic dermatitis mapping.** Only the 52 `eczema_atopic` (+10 `eczema_eyelids`) URLs are explicitly atopic. Otherwise, treat "eczema" as the atopic dermatitis proxy class.

### Gaps
- The CVPR paper's reported overall label-error rate from its dermatologist QC sample was not re-verified here, because the paper was not fetched. Do not quote a specific percentage without checking arXiv 2104.09957.
- The current fraction of broken URLs per class is unknown. It was not tested, to avoid mass-requesting third-party sites.

---

## 3. Kaggle "Dermnet" (shubhamgoel27): classes, per-class counts, how it merges these diseases, copyright

### Takeaway
The 23-class Kaggle Dermnet dataset (about 19,559 images) has three of the four target conditions as folders: Atopic Dermatitis (489 train / 123 test), Eczema (1,235 / 309), and Poison Ivy & other Contact Dermatitis (260 / 65). Psoriasis is **merged with lichen planus** (1,405 / 352). There is **no seborrheic dermatitis class**; "Seborrheic Keratoses and other Benign Tumors" is a different disease. It has no body-site metadata, and its copyright and provenance are murky.

### Cited Findings
- **Class structure and names.**
  - The dataset has 23 classes. Class names on Hugging Face and Roboflow mirrors include "Atopic Dermatitis Photos", "Eczema Photos", "Poison Ivy Photos and other Contact Dermatitis", and "Psoriasis pictures Lichen Planus and related diseases".
  - Mirrors: [HF mirror WahajRaza/Dermnet](https://huggingface.co/datasets/WahajRaza/Dermnet); [Roboflow Dermnet mirror](https://universe.roboflow.com/class-l9lh0/dermnet/dataset/5); [CS231N report](https://cs231n.stanford.edu/papers/text_file_841490530-CS231N_Final_Project_Report.pdf)
  - These are search-snippet-level verifications only; Kaggle and HF could not be fetched directly.
- **Per-class counts** (a peer-reviewed paper sourcing the images from Kaggle shubhamgoel27/dermnet, about 19,559 images total).
  - Training counts: Atopic Dermatitis 489, Eczema 1,235, Poison Ivy/contact dermatitis 260, Psoriasis/Lichen Planus 1,405.
  - The Kaggle test directory shows Atopic Dermatitis 123, Eczema 309, Poison Ivy 65, Psoriasis 352.
  - Source: [MobileNet-V2 skin disease paper, PMC12092329](https://pmc.ncbi.nlm.nih.gov/articles/PMC12092329/); [Kaggle Dermnet](https://www.kaggle.com/datasets/shubhamgoel27/dermnet). Figures were obtained via search snippet; the pages could not be opened directly.
- **Other "DermNet" versions report different numbers.** One paper reports 807 Atopic Dermatitis, 1,950 Eczema, 373 Poison Ivy and 2,112 Psoriasis out of about 23,000 images. — [Applied Sciences 2020, 10(7):2488](https://www.mdpi.com/2076-3417/10/7/2488)
- **Image resolution.** Images "vary in resolution". — [CS231N report](https://cs231n.stanford.edu/papers/text_file_841490530-CS231N_Final_Project_Report.pdf)
- **Provenance conflict.**
  - The CS231N report describes the data as a public portion of the "Dermnet Skin Disease Atlas", which is the US site dermnet.com.
  - Some papers describe DermNet as DermNet NZ.
  - The Kaggle card itself could not be read to resolve this.
  - Source: [CS231N report](https://cs231n.stanford.edu/papers/text_file_841490530-CS231N_Final_Project_Report.pdf); [arXiv 2401.14497](https://arxiv.org/html/2401.14497v2)
- **DermNet NZ copyright.**
  - Copyright in all images remains with DermNet or its licensors, and some images are third-party licensed. — [DermNet image licence](https://dermnetnz.org/image-licence)
  - Watermarked images are usable under CC BY-NC-ND 3.0 NZ with attribution. — [DermNet FAQ](https://dermnetnz.org/faq)
  - Unwatermarked high-resolution images require a licence fee. — [DermNet image licence](https://dermnetnz.org/image-licence)
  - DermNet's ML image dataset is a separate **paid** product, priced per image. — [DermNet dermatology image dataset](https://dermnetnz.org/dermatology-image-dataset)
- **Licence shown on Kaggle.** Unverified; Kaggle was blocked.

### Inferences
- **How to filter.** Keep only the four relevant folders.
  - Map "Atopic Dermatitis Photos" + "Eczema Photos" to one Eczema/AD class, or keep them separate with caution, because the boundary is not clinically clean.
  - Map "Poison Ivy Photos and other Contact Dermatitis" to Contact Dermatitis.
  - "Psoriasis pictures Lichen Planus and related diseases" cannot be cleanly split into psoriasis without manual relabelling.
- **Facial content.** There is no site metadata. Facial images must be found by face detection plus manual review. The atlas photos are mostly close-up crops of the body, hands and limbs, which is an inference to be verified by inspection.
- **Copyright risk.** If the data derives from DermNet NZ, the CC BY-NC-ND "no derivatives" term and the paid-dataset policy raise copyright concerns for training. If it derives from dermnet.com, that site's terms apply, and they were not verified. An academic FYP can probably justify non-commercial research use, but should **not redistribute** images and should state this limitation.
- **Duplicates.** Kaggle Dermnet, its HF and Roboflow mirrors, and many "skin disease" Kaggle sets re-package the same DermNet images. Combining them will create duplicates and train/test leakage. De-duplicate with perceptual hashing (pHash or dHash) before splitting.

### Gaps
- The Kaggle card text, including stated licence, uploader provenance and file format, could not be read directly; kaggle.com was blocked in the session.
- It is unverified whether DermNet's seborrheic dermatitis images are folded into "Eczema Photos" or another Kaggle folder.

---

## 4. SD-198 / SD-260 (Sun et al., ECCV 2016): availability

### Takeaway
SD-198 has 6,584 clinical images across 198 classes and was released as "publicly available". Its official host (derm.cs.sfu.ca) could not be confirmed live. Only an unofficial Hugging Face mirror surfaced, and no official SD-260 download route was found.

### Cited Findings
- **SD-198 description.** The ECCV 2016 chapter describes 6,584 images from 198 classes and calls the dataset "publicly available". DOI: 10.1007/978-3-319-46466-4_13. — [DOI link](https://www.doi.org/10.1007/978-3-319-46466-4_13)
- **Hosting.** derm.cs.sfu.ca is cited in aggregator listings as the source, but it was not confirmed live. — [wizwand SD-198 listing](https://www.wizwand.com/dataset/sd-198)
- **Unofficial mirror.** A community HF mirror exists, not tied to the original authors, with an unknown licence. — [HF resyhgerwshshgdfghsdfgh/SD-198](https://huggingface.co/datasets/resyhgerwshshgdfghsdfgh/SD-198/discussions)
- **SD-260.** It is cited as "publicly available" by a secondary Mendeley dataset, but no official source was found. — [Mendeley synthetic dermatology dataset](https://data.mendeley.com/datasets/bb844rcjx5)

### Inferences
- SD-198 is not a practical primary source for the FYP: the official link is uncertain, the mirror's provenance is unknown, and there is no body-site metadata. Its source images (DermQuest, which has since closed) also carry unclear copyright.

### Gaps
- Exact SD-198 class names and per-class counts for atopic dermatitis, seborrheic dermatitis, contact dermatitis and psoriasis were not verified.
- No official SD-260 paper or download page was found.

---

## 5. Large 2024–2026 dermatology datasets (Derm1M and others)

### Takeaway
Derm1M (ICCV 2025) is huge, with 403,563 unique images across 390 conditions. It is an image–**text** dataset from YouTube, PubMed, forums and slides, licensed CC BY-NC 4.0 and gated on HF. It has no documented body-site field. It is better suited to pre-training than to building clean facial class folders.

### Cited Findings
- **Size.** 1,029,761 image–text pairs, 403,563 unique images, 390 skin conditions and 130 clinical concepts.
- **Sources.** YouTube, PubMed, medical forums, public datasets and teaching slides.
- **Licence.** CC BY-NC 4.0; "Commercial use requires separate permission".
- **Files.** The release includes a `label` column in the CSVs, `concept.csv` and `ontology.json`.
- **Body-site metadata.** Not mentioned in the README.
- Source for the points above: [Derm1M README](https://raw.githubusercontent.com/SiyuanYan1/Derm1M/main/README.md)
- **Access.** Hosted on HF at `redlessone/Derm1M` with gated access: users must agree to terms and state affiliation and purpose. The ICCV 2025 paper is on CVF Open Access. — [HF card](https://huggingface.co/datasets/redlessone/Derm1M/blob/main/README.md); [ICCV 2025 paper](https://openaccess.thecvf.com/content/ICCV2025/html/Yan_Derm1M_A_Million-scale_Vision-Language_Dataset_Aligned_with_Clinical_Ontology_Knowledge_ICCV_2025_paper.html)

### Inferences
- **Filtering approach.** One could filter Derm1M by `label`, e.g. atopic dermatitis, seborrheic dermatitis, contact dermatitis and psoriasis, and then use caption keywords ("face", "cheek", "eyelid", "nasolabial", "forehead") to find facial images.
- **Caveats.** Captions are noisy and the images include dermoscopy and slide screenshots. Its sources (YouTube, forums) overlap heavily with atlas and DermNet content, so duplicates with other sets are likely.
- **Licence fit.** CC BY-NC 4.0 fits academic FYP use; the team must request gated access.

### Gaps
- "DermaSynth" (synthetic dermatology images) was not researched in time; its details are unverified.
- Derm1M per-class counts for the four target conditions were not obtainable, because the HF card and files were blocked.

---

## 6. Smaller Kaggle / Roboflow / Mendeley sets and any facial seborrheic dermatitis dataset

### Takeaway
No public dataset dedicated to **facial seborrheic dermatitis photographs** was found. A few small Roboflow "face skin" projects list eczema or seborrheic_dermatitis classes, but their counts, labellers and licences are mostly unverified. A Bangladeshi smartphone dataset (SkinDisNet, Mendeley 2025) may include eczema-type classes and is regionally relevant to Pakistan.

### Cited Findings
- **Roboflow "Face skin health" (yohanes-nuwara).**
  - 13 classes, including `seborrheic_dermatitis` alongside acne-type labels (blackhead, pimples, milium); "870 images" appears on the page but is unconfirmed as the total.
  - Licence and labeller are unverified.
  - Source: [Roboflow face-skin-health](https://universe.roboflow.com/yohanes-nuwara/face-skin-health)
- **Roboflow "Face Skin Diseases" (facial-skin-dataset).** Classes are acne, eczema, herpes, panu and rosacea; CC BY 4.0 (per search snippet). — [Roboflow face-skin-diseases](https://universe.roboflow.com/facial-skin-dataset/face-skin-diseases)
- **Roboflow "Face Skin Diseases" (alvin-afae5).** Acne and eczema only. — [Roboflow face-skin-diseases-iq4xp](https://universe.roboflow.com/alvin-afae5/face-skin-diseases-iq4xp)
- **Roboflow "Dermatitis".** A general dermatitis project; contents unverified. — [Roboflow dermatitis](https://universe.roboflow.com/medicine-bwwtt/dermatitis)
- **Kaggle-sourced "Eczema & Tinea" (via hyper.ai mirror).** 2,147 images, binary eczema vs. tinea, licence "Other". — [hyper.ai dataset 51929](https://hyper.ai/en/datasets/51929)
- **SkinDisNet (Mendeley Data v2, June 2025).**
  - 1,710 preprocessed smartphone images (plus 11,970 augmented) from 416 patients, with 6 classes.
  - Images were captured during consultations with dermatologists in Bangladesh, and the CSV metadata has 7 attributes.
  - The full class list was not confirmed; the snippet showed "Tinea Corporis".
  - Source: [Mendeley SkinDisNet](https://data.mendeley.com/datasets/yj3md44hxg/2)
- **Facial seborrheic dermatitis literature.** No dedicated public facial dataset was found. The closest are private or non-facial:
  - a scalp psoriasis vs. seborrheic dermatitis **dermoscopy** study (1,624 images, 735 patients) — [Frontiers in Medicine 2022](https://www.frontiersin.org/articles/10.3389/fmed.2022.965423)
  - a JMIR rosacea study with 24,736 facial photos that used facial seborrheic dermatitis as a confounder class (private) — [JMIR Med Inform 2021](https://medinform.jmir.org/2021/3/e23415/PDF)
  - a 2019 IEEE Access face-disease study using 2,656 face images from the Xiangya-Derm clinical dataset (six classes, not confirmed to include seborrheic dermatitis; private) — [DOAJ record](https://doaj.org/article/35a3047222994c3c935865e528d811d8)

### Inferences
- **Roboflow sets are typically non-expert-labelled.** Labellers are student or hobbyist uploaders, and the sets often re-host DermNet or Google-scraped images. Use them only after manual review, and check each project's licence on its page.
- **Facial seborrheic dermatitis is the weakest class.** Realistically available facial images are about 19 from SCIN head/neck plus a portion of Fitzpatrick17k's 126 after face review. That is likely well under 100 verified facial images, which is too few for a reliable stand-alone class.
- **SkinDisNet.** If its classes include eczema or atopic dermatitis, it would add South-Asian skin tones (FST IV–VI). That would counter SCIN's and Fitzpatrick17k's FST II–III skew. Worth checking manually.

### Gaps
- Roboflow per-class counts, annotation types and licences could not be verified (roboflow.com blocked).
- The Mendeley SkinDisNet class list and licence could not be verified (mendeley.com blocked).
- Kaggle "Psoriasis"-specific datasets were not individually verified.

---

## 7. Cross-cutting: label reliability, duplicates, and a realistic plan for these four conditions

### Takeaway
The labels differ in trustworthiness:
- **SCIN** has dermatologist differentials with confidence scores and is the most trustworthy for phone photos.
- **Fitzpatrick17k** labels come from atlas captions (mostly un-QC'd, with visible noise).
- **Kaggle Dermnet** labels come from atlas website categories (coarse and merged).
- **Roboflow** labels are by uploaders (non-expert).

Facial-specific yields are small for all four conditions. A realistic FYP strategy is to train on whole-body atlas images for these classes and to evaluate on SCIN head/neck, plus manually verified facial images.

### Cited Findings
- **SCIN labels.** Up to 3 dermatologists per case, with confidence 1–5. — [SCIN schema](https://github.com/google-research-datasets/scin/blob/main/dataset_schema.md)
- **SCIN known issues.** 15 duplicate images; 48 gradable cases without a label. — [SCIN GitHub](https://github.com/google-research-datasets/scin)
- **Fitzpatrick17k labels.** The `qc` column is empty for the large majority of the relevant classes, e.g. 637 of 653 psoriasis images (computed). — [fitzpatrick17k.csv](https://raw.githubusercontent.com/mattgroh/fitzpatrick17k/main/fitzpatrick17k.csv)
- **Kaggle Dermnet labels.** Psoriasis is merged with lichen planus. — [MobileNet-V2 paper PMC12092329](https://pmc.ncbi.nlm.nih.gov/articles/PMC12092329/)

### Inferences
- **Approximate facial-image yield per target class, from verifiable public sources:**

| Class | Facial / head-neck yield |
|---|---|
| Eczema/AD | about 84 SCIN head/neck images, + 10 Fitzpatrick17k eyelid images, + an unknown number of facial images in Kaggle "Atopic Dermatitis" (612 total) after review |
| Contact dermatitis | about 118 SCIN head/neck images (all contact labels) + review of Fitzpatrick17k (430) and Kaggle Poison Ivy (325) |
| Psoriasis | 44 SCIN head/neck images + 29 Fitzpatrick17k scalp images; facial psoriasis is clinically less common, so a low yield is expected |
| Seborrheic dermatitis | 19 SCIN head/neck images + Fitzpatrick17k's 124 true seborrheic dermatitis images (126 minus 2 SK) needing review; no Kaggle Dermnet class |

- **Recommendations for these four classes:**
  - **(a)** Merge "Atopic dermatitis" and "Eczema" into one class.
  - **(b)** Treat seborrheic dermatitis either as a lower-confidence class or by merging it into a broader "facial dermatitis (eczema/seborrheic/contact)" group.
  - **(c)** Consider dropping psoriasis from a face-focused app, or keeping it with a caveat.
  - **(d)** Always exclude "Seborrheic Keratoses" from seborrheic dermatitis.
  - **(e)** Deduplicate across DermNet-derived sets with pHash before the train/val/test split.
  - **(f)** Report per-skin-tone performance, because the FST V–VI counts are very small in SCIN and Fitzpatrick17k for these classes.
- **Expertise labelling for the team.** Treat SCIN labels as **dermatologist-assigned from photos (no biopsy)**. Treat Fitzpatrick17k and DermNet labels as **atlas-curator-assigned**, which is clinically sourced but uncurated for ML. Treat Roboflow and Kaggle repackages as **non-expert repackaging**.

### Gaps
- The true facial counts in Fitzpatrick17k, Kaggle Dermnet and Derm1M require image-level review and could not be computed from metadata.
- The degree of image overlap between Kaggle Dermnet, HF mirrors and Derm1M was not measured.
