# Sources of real facial photographs for a "NO TARGET CONDITION VISIBLE" (normal/healthy facial skin) class, DERM-AI

Research date: 2026-12-17. Network note: in this research session only github.com pages could be fetched directly. kaggle.com, huggingface.co, universe.roboflow.com, figshare.com, chicagofaces.org, ai.meta.com, susanqq.github.io (UTKFace) and hyper.ai all failed DNS resolution in the sandbox. Facts about those sources therefore come from web-search snippets that quote those pages, not from a direct page read. They are marked "(search snippet)" and should be re-checked on the live page before they are cited in the final project report.

## Q1. Skin-focused datasets with a normal / healthy / clear facial class

### Takeaway
No public, clinically labelled dataset was found that offers a verified "healthy facial skin" class with a clear licence. The closest options are cosmetic "skin type" sets (Kaggle "Oily, Dry and Normal Skin Types", several Roboflow "skin type" projects with a `normal` class). Their labels are cosmetic, not diagnostic, and their provenance and licences are unclear, so they cannot be used as "condition-free" without re-screening. Google's SCIN is consented and dermatologist-labelled, with a permissive custom licence, but it is a disease dataset, and its few cases with no condition label are not a healthy class. ACNE04 has no clear-skin grade: its lowest grade, "Mild", is still acne (1-5 lesions).

### Cited Findings
**Kaggle "Oily, Dry and Normal Skin Types Dataset"**
- Third-party mirrors describe it as a Kaggle dataset of oily, dry and normal skin-type images, about 125.94 MB, distributed as `Oily-Dry-Skin-Types.zip`. The Kaggle page itself (author, licence, per-class counts) could not be opened. — [hyper.ai mirror (search snippet)](https://hyper.ai/datasets/29718)
- A derived "Oily & Dry Skin Dataset (ROI)" segments images into regions labelled oily, normal and dry, and says it was sourced from Kaggle. — [GTS.ai](https://gts.ai/dataset-download/oily-dry-skin-dataset-roi/)
- These are cosmetic skin-type labels, so "normal" means "neither oily nor dry", not "free of acne, rosacea, seborrheic dermatitis or melasma". (This follows from the label definitions; no source says the images were screened for disease.)

**Roboflow Universe skin-type projects (several have a `normal` class)**
- Search found multiple community projects:
  - [skin-type-classifier/skin-type-p6qv7](https://universe.roboflow.com/skin-type-classifier/skin-type-p6qv7)
  - [faceinc/skin-type-classification](https://universe.roboflow.com/faceinc/skin-type-classification)
  - [theaskin/skin-types](https://universe.roboflow.com/theaskin/skin-types)
  - [m-rizki-fatihah/skin-type-classification-vy8ov](https://universe.roboflow.com/m-rizki-fatihah/skin-type-classification-vy8ov)
  - cheek and nose ROI sets from ai-widetech: [cheek](https://universe.roboflow.com/ai-widetech-kpxhm/skin-classification-cheek), [nose](https://universe.roboflow.com/ai-widetech-kpxhm/skin-classification-nose)
- At least one lists the classes normal, combination, dry and oily. — [Roboflow search results (search snippet)](https://universe.roboflow.com/skin-type-classifier/skin-type-p6qv7)
- A Roboflow "Face Skin Diseases" project has the classes acne, eksim, herpes, panu and rosacea, with no normal class. — [Roboflow Face Skin Diseases (search snippet)](https://universe.roboflow.com/facial-skin-dataset/face-skin-diseases)

**Hugging Face**
- `MegPaulson/Healthy_Skin` exists as parquet image/text data, but search showed no description, label list or licence. — [HF tree (search snippet)](https://huggingface.co/datasets/MegPaulson/Healthy_Skin/tree/04ba3d40a709bdcbd10ad29408460137a81577be/data)
- `havaferber/dermaglow-skin-faces` has id and gender columns. Its contents, origin (real or generated) and licence could not be read. — [HF (search snippet)](https://huggingface.co/datasets/havaferber/dermaglow-skin-faces)
- `UniDataPro/facial-skin-condition-dataset` is a commercial dataset with a limited free preview. Its card lists skin diseases, lesions, acne and rashes, and search showed no healthy class. — [HF card (search snippet)](https://huggingface.co/datasets/UniDataPro/facial-skin-condition-dataset/blob/main/README.md)
- `Nexdata/Human_Facial_Skin_Defects_Data` covers five defect types: acne, acne marks, stains, wrinkles and dark circles. It is commercial (Nexdata) and has no healthy class. — [HF card](https://huggingface.co/datasets/Nexdata/Human_Facial_Skin_Defects_Data)
- `czty/SkinGPTX-Images` has 35 label classes, including "Acne and Rosacea Photos". Whether it has a healthy class is unverified. — [HF viewer (search snippet)](https://huggingface.co/datasets/czty/SkinGPTX-Images/viewer/default/train)

**Google SCIN (Skin Condition Image Network)**
- 5,000+ volunteer contributions (10,000+ images) of common dermatology conditions, crowdsourced from US Google Search users through a "voluntary, consented image donation application". — [SCIN GitHub](https://github.com/google-research-datasets/scin)
- Labels: dermatologist condition labels, estimated Fitzpatrick skin type (eFST), layperson-estimated Monk Skin Tone (eMST), and self-reported Fitzpatrick skin type. — [SCIN GitHub](https://github.com/google-research-datasets/scin)
- 48 cases are marked gradable but have no condition label, "likely ungradable because multiple conditions were present". These are not healthy-skin cases. — [SCIN GitHub](https://github.com/google-research-datasets/scin)
- Licence: the custom "SCIN Data Use License".
  - It grants a "worldwide, royalty-free, non-sublicensable … non-exclusive, irrevocable license" to reproduce, share and adapt the material, and has no non-commercial clause.
  - Attribution and marking of changes are required.
  - "Re-identification or re-linking of any such individual subjects is strictly prohibited". Breaking any term ends the licence automatically.
  - [SCIN LICENSE](https://github.com/google-research-datasets/scin/blob/main/LICENSE)
- Recruitment through Google Search ads is described in the paper. — [arXiv 2402.18545](https://arxiv.org/pdf/2402.18545)
- Known issues: 15 duplicate images (42 appearances in total) and one missing file. — [SCIN GitHub](https://github.com/google-research-datasets/scin)

**ACNE04 (clarifying "level 0")**
- ACNE04 has 1,457 images and 18,983 lesion boxes across four Hayashi-based grades: Mild, Moderate, Severe and Very Severe. — [arXiv 2607.26461 (search snippet)](https://arxiv.org/pdf/2607.26461)
- Hayashi thresholds: 1-5 lesions is mild, 6-20 moderate, 21-50 severe, more than 50 very severe. Even "level 0" (Mild) images contain acne lesions. — [ACNE04 search snippet, paperswithcode / arXiv papers](https://astro.paperswithcode.com/dataset/acne04)
- Per-grade counts differ by source: 497/637/186/137 in one source, 493/647/188/129 in another (each totals 1,457). The standard split is 1,049 train / 116 val / 292 test. — [arXiv 2610.00294 (search snippet)](https://arxiv.org/pdf/2610.00294); [arXiv 2609.31326 (search snippet)](https://arxiv.org/pdf/2609.31326)
- Licence: "This work is free for academic usage." For other uses, contact the author. — [xpwu95/ldl GitHub](https://github.com/xpwu95/ldl)

### Inferences
- ACNE04 level 0 must not be used as "normal". It is mild acne, and using it would teach the model that mild acne is healthy.
- Kaggle and Roboflow "normal" skin-type folders are usable at most as a candidate pool. Most Roboflow and Kaggle community uploads do not document who labelled the images, whether subjects consented, or whether images were scraped from the web. Each image needs re-screening for all four target conditions, and the uploader's licence field should be checked one by one. Licence fields on Roboflow are uploader-chosen and do not prove rights to the underlying photos.
- SCIN's licence is the most permissive among the dermatology-specific sources, and the data are consented with skin-tone labels. But SCIN is a disease dataset that is mostly not facial. Its value here is mainly as a source of hard negatives (other conditions) or out-of-distribution test images, not as a source of normal faces.

### Gaps
- Not verified because the hosts were unreachable: the exact Kaggle URL, author, licence and per-class counts for "Oily, Dry and Normal Skin Types"; image counts and licences of the Roboflow skin-type projects; the contents and licences of the `MegPaulson/Healthy_Skin` and `dermaglow-skin-faces` Hugging Face datasets, including whether they are real or AI-generated.
- I could not confirm whether SCIN contains face or head images in meaningful numbers. Its README does not state body-site distribution.
- No dataset was found with a dermatologist-verified "clear facial skin" class.

## Q2. General real-face datasets with clear licences that could supply normal faces after screening

### Takeaway
Licence-clean, consented, high-quality options exist:
- **London Face Research Lab set** (CC BY, consented, 102 faces): small.
- **Chicago Face Database family** (597 + 88 + 142 models): free for research, but no redistribution without written consent.
- **MR2** (74 faces): Creative Commons, but the variant is unconfirmed.
- **Casual Conversations v2** (5,567 consenting participants, Fitzpatrick and Monk labels): its licence restricts training to certain labels.

Large web-scraped sets give volume but not clinical cleanliness: FFHQ (70k, Flickr), FairFace (CC BY 4.0 labels), CelebA (non-commercial, celebrities with heavy makeup), UTKFace. None of them verifies that skin is free of the target conditions, so team or clinician screening is mandatory.

### Cited Findings
**FFHQ (NVIDIA)**
- 70,000 PNG images at 1024×1024, aligned and cropped with dlib, crawled from Flickr. Mechanical Turk was used to remove statues, paintings and photos of photos. — [NVlabs/ffhq-dataset](https://github.com/NVlabs/ffhq-dataset)
- Per-image licences: CC BY 2.0, CC BY-NC 2.0, Public Domain Mark 1.0, CC0 1.0, or U.S. Government Works. Author and licence for each image are recorded in the metadata. — [NVlabs/ffhq-dataset](https://github.com/NVlabs/ffhq-dataset)
- The dataset itself (metadata, scripts, documentation) is licensed "Creative Commons BY-NC-SA 4.0 license by NVIDIA Corporation". The page also says the dataset should not be used to develop or improve facial recognition technology. — [NVlabs/ffhq-dataset](https://github.com/NVlabs/ffhq-dataset)
- "Considerable variation in terms of age, ethnicity and image background"; "good coverage of accessories such as eyeglasses, sunglasses, hats". It inherits Flickr's biases. — [NVlabs/ffhq-dataset](https://github.com/NVlabs/ffhq-dataset)
- Opt-out: photographers can tag `no_cv`, change the licence, or email researchinquiries@nvidia.com. Consent is from the uploader through the CC licence, not from the subject. — [NVlabs/ffhq-dataset](https://github.com/NVlabs/ffhq-dataset)
- The FFHQ README says nothing about makeup or filters. — [NVlabs/ffhq-dataset](https://github.com/NVlabs/ffhq-dataset)

**FairFace**
- "License: CC BY 4.0". Faces were cropped and aligned with dlib `get_face_chip()` at padding 0.25 (main) or 1.25 (bias experiments). Labels are race, gender and age, in separate train/val label files. — [joojs/fairface](https://github.com/joojs/fairface)
- The README does not state image count, resolution, image source or consent. — [joojs/fairface](https://github.com/joojs/fairface)

**Chicago Face Database (CFD) family**
- Main CFD has 597 unique individuals; CFD-MR has 88 self-reported multiracial individuals (recruited in the US); CFD-INDIA has 142 individuals recruited in Delhi. — [Chicago Face DB search snippets: wittenbrink.org](https://wittenbrink.org/research/?p=380); [CFD-MR, PMC8219557](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC8219557/); [Frontiers 2021](https://www.frontiersin.org/articles/10.3389/fpsyg.2021.627678)
- Terms: free for the scientific community, cite Ma, Correll & Wittenbrink (2015). The materials may not be redistributed or published without written consent from the University of Chicago Center for Decision Research. An access form has been required since v3.0 (from an unofficial list, not confirmed). — [Princeton face databases guide (search snippet)](https://libguides.princeton.edu/facedatabases); [Ramot-Lab Face_databases](https://github.com/Ramot-Lab/Face_databases)
- Original paper: [Ma et al. 2015, Behav Res Methods](https://dx.doi.org/10.3758/s13428-014-0532-5)

**Face Research Lab London Set (DeBruine & Jones)**
- 102 adult faces at 1350×1350 px in full colour, photographed in London in April 2012. Self-reported age, gender and ethnicity are in `london_faces_info.csv`, along with attractiveness ratings from 2,513 raters. — [figshare 5047666 (search snippet)](https://figshare.com/articles/Face_Research_Lab_London_Set/5047666); [LondonSet info](https://iholzleitner.github.io/facefuns/reference/LondonSet_info.html)
- Licence: CC BY. The exact version, "CC BY 4.0", is stated in the brief but was not seen directly. DOI 10.6084/m9.figshare.5047666.v5. Subjects agreed to their images being used in research and related illustration. — [rdrr stimsets README](https://rdrr.io/github/debruine/stimsets/f/README.md); [figshare (search snippet)](https://figshare.com/articles/Face_Research_Lab_London_Set/5047666)

**MR2 (Multi-Racial Mega-Resolution)**
- 74 high-resolution images of paid volunteers, men and women of European, African and East Asian ancestry. It was built because most face sets are low-resolution or compressed. — [Strohminger et al. 2016, Behav Res Methods](https://link.springer.com/10.3758/s13428-015-0641-9)
- "Available under a Creative Commons license". The variant was not confirmed. — [scite author page (search snippet)](https://scite.ai/authors/vladimir-chituc-mvgPdg)

**Casual Conversations v2 (Meta)**
- 5,567 paid participants, 26,467 videos, 7 countries. Consent-driven: participants explicitly consented to research use. — [arXiv 2303.04838](https://ar5iv.labs.arxiv.org/html/2303.04838); [Meta dataset page (search snippet)](https://ai.meta.com/datasets/casual-conversations-v2-dataset/)
- Apparent skin tone was annotated on both Fitzpatrick (6) and Monk (10) scales, with more than 90% of annotations at medium-to-high confidence. — [Meta blog (search snippet)](https://ai.meta.com/blog/casual-conversations-v2-dataset-measure-fairness/); [arXiv 2303.04838](https://www.arxiv.org/pdf/2303.04838)
- Licence: limited. Models may be evaluated on the provided labels, but training is only allowed on certain labels. Read the full licence before any training use. — [Meta CCv2 page (search snippet)](https://ai.meta.com/datasets/casual-conversations-v2-dataset/)
- The data are video, so frames would have to be extracted.

**FACET (Meta)**
- "Intended to be used for computer vision research for the purposes permitted under our Data License". The licence is listed as "Limited". Images are licensed from a large photo company. — [Meta FACET (search snippet)](https://ai.meta.com/datasets/facet/)

**CelebA (CUHK MMLAB)**
- 202,599 images of 10,177 identities, with 5 landmarks and 40 binary attributes. Non-commercial research only, no redistribution. The images were taken from the Internet and are not MMLAB property. — [CelebA official](https://mmlab.ie.cuhk.edu.hk/projects/CelebA.html); [TFDS catalog](https://www.tensorflow.org/datasets/catalog/celeb_a)

**SCUT-FBP5500**
- Facial beauty prediction set, collected for research. Commercial use requires contacting the authors; hyper.ai lists it as Non-Commercial. — [arXiv 1801.06345](https://arxiv.org/abs/1801.06345); [HF mirror (search snippet)](https://huggingface.co/MnLgt/scut-fbp5500)

### Inferences
- **Consent and licence quality, best to worst:**
  1. London set: CC BY, subjects consented to research use.
  2. Casual Conversations v2: subjects explicitly consented, but training use is restricted.
  3. CFD / CFD-MR / CFD-INDIA: lab-recruited, research use, no redistribution.
  4. MR2: paid volunteers, CC licence.
  5. FFHQ: photographer licence only, no subject consent, dataset BY-NC-SA.
  6. FairFace: CC BY 4.0 dataset licence, but web-sourced images.
  7. CelebA, UTKFace, SCUT-FBP5500: web-scraped, non-commercial.
- **Skin-condition-free status is not verified in any of these datasets.** Every face set above was built for face perception, recognition or fairness, not dermatology. Any of them can contain acne, rosacea, melasma or seborrheic dermatitis. A manual screening step by the team, ideally with clinician spot-checks, is required.
- **Makeup, filters and compression:**
  - Celebrity sets (CelebA) and Flickr portraits (FFHQ) often show makeup, retouching, beauty filters and studio lighting. These hide skin texture and erythema, which risks normal-class images looking smoother than real selfies.
  - Chicago Face Database standard-protocol photos are controlled studio shots. That they have neutral backgrounds and no heavy makeup is my understanding of the protocol, not verified in this session.
- **Dataset licence vs. ML training:** a project model trained on BY-NC-SA FFHQ data should be kept non-commercial. The project should also avoid redistributing images from CFD or CelebA (for example, in a public GitHub repo for the final-year project).

### Gaps
- Not verified this session:
  - FairFace image count (commonly cited as 108,501) and its source (YFCC-100M Flickr)
  - UTKFace terms (commonly "non-commercial research only", 20k+ images, ages 0-116); site unreachable
  - Labeled Faces in the Wild terms
  - 10k US Adult Faces licence (no results)
  - FACET image count and whether it has skin-tone labels
  - exact CC version of MR2
  - exact wording of the CCv2 licence on which labels may be used for training
  - CFD photo-capture details (makeup and lighting rules)
- No source states the makeup or filter prevalence of FFHQ, FairFace or CelebA.

## Q3. Best fit for a smartphone-like screening context, and recommended protocol for building the normal class

### Takeaway
No single source matches the smartphone-selfie domain. Casual Conversations v2 (consented, natural-setting video, skin-tone labelled) is closest to real phone capture but has training restrictions. The London set and CFD/MR2 are clean and consented but are studio shots. FFHQ and FairFace are diverse but are filtered, web-sourced portraits. The safest design for a final-year project:
- build the normal class mainly from consented, licence-clear sources;
- screen every image against the four target conditions, with a clinician checking a sample;
- match the normal images' framing, resolution and compression to the disease-class images, to prevent shortcut learning.

### Cited Findings
- FFHQ images are aligned and cropped to 1024×1024 by dlib from Flickr photos. Disease atlas images are not aligned this way, so alignment and resolution artefacts can become class cues. — [NVlabs/ffhq-dataset](https://github.com/NVlabs/ffhq-dataset)
- FairFace crops are dlib-aligned with padding 0.25 or 1.25. Whichever padding is chosen changes how much of the face, hair and background is visible. — [joojs/fairface](https://github.com/joojs/fairface)
- MR2 was built specifically because most face sets are low-resolution or compressed. — [Strohminger et al. 2016](https://link.springer.com/10.3758/s13428-015-0641-9)
- SCIN images are self-taken by consumers (crowdsourced through Google Search), which makes them the closest public dermatology data to the smartphone domain. — [SCIN GitHub](https://github.com/google-research-datasets/scin); [arXiv 2402.18545](https://arxiv.org/pdf/2402.18545)
- Casual Conversations v2 has Fitzpatrick and Monk annotations, so normal-class skin-tone balance can be measured directly. — [Meta blog (search snippet)](https://ai.meta.com/blog/casual-conversations-v2-dataset-measure-fairness/)

### Inferences (recommended protocol)

**1. Source selection.** Prioritise images in this order:
1. Team-collected consented selfies, under an ethics-approved protocol, if feasible.
2. London set and CFD/CFD-MR/CFD-INDIA and MR2: consented, diverse, with Indian and multiracial coverage. Use them under research terms and do not redistribute.
3. FFHQ images with CC0, Public Domain or CC BY per-image licences, filtered using the FFHQ metadata. This is better than taking all of FFHQ under BY-NC-SA.
4. FairFace (CC BY 4.0) for skin-tone diversity.

Exclude CelebA as the primary source because of makeup, retouching and the non-commercial terms. Exclude all synthetic faces (StyleGAN outputs, thispersondoesnotexist, Generated Photos).

**2. Screening criteria (exclude an image if any apply):**
- any visible inflammatory papules, pustules, comedones, nodules or acne scars;
- persistent centrofacial erythema, telangiectasia or flushing pattern;
- greasy yellow scale or erythema in the nasolabial folds, eyebrows or hairline;
- symmetric brown macules or patches on the cheeks, forehead or upper lip;
- heavy makeup, beauty filter or retouching, or skin that is not assessable because of glasses, hair, hats, extreme angles, motion blur or very low resolution;
- non-photographic images (paintings, statues);
- children under the target age, if the target population is adults.

**3. Annotation.**
- Two team members label each image independently ("no target condition visible" / "exclude" / "uncertain").
- Images with disagreement or "uncertain" go to a dermatologist or clinician.
- The clinician also reviews a random sample, for example 10-20% of the "normal" set, and inter-rater agreement (Cohen's kappa) is reported.
- Record the label as "no target condition visible", not "healthy", because the absence of disease cannot be confirmed from a photo.

**4. Domain matching to avoid shortcut learning.**
- Apply the same face detection and crop pipeline (same margin) to all five classes.
- Resize all classes to the same resolution (MobileNetV3 input of 224 px).
- Re-compress all images with the same JPEG quality.
- Strip borders, watermarks and text overlays. These are common in clinical atlas images such as DermNet.
- Use colour-jitter and blur augmentation on all classes alike.
- Avoid normal images that are systematically higher in resolution, more frontal or studio-lit than the disease images.
- Optionally include close-up skin patches, not only full faces, if the disease images are close-ups.

**5. Checks for shortcuts.**
- Train a "source classifier" probe, or look at Grad-CAM, to confirm the model focuses on skin rather than background, hair or borders.
- Report per-source and per-Fitzpatrick/Monk-tone performance.
- Hold out entire sources for testing, so that test images never come from the same dataset as training images.

**6. Documentation.** For each normal-class image, keep a provenance and licence table: source, original licence, consent type, screener IDs, and clinician check.

### Gaps
- No published study was found in this session that measures shortcut learning between face-portrait "normal" classes and atlas disease images in facial dermatology. This recommendation is based on general domain-shift reasoning, not a cited facial-dermatology benchmark.
- Recommended class sizes and the normal-to-disease ratio for MobileNetV3 were not researched.
