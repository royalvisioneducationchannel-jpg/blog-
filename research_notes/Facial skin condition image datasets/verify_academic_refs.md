# Verification of academic-repository dataset facts and medical references

Method (21 Dec 2026): facts were read first-hand from primary sources, not from search snippets. Sources: Mendeley Data public API (`https://data.mendeley.com/public-api/datasets/<id>`, which returns licence, description, file list and sizes), Harvard Dataverse API plus the HAM10000 metadata file, the ISIC Archive (MILK10k DOI page and its metadata CSV, which were downloaded and counted), the ICCV 2019 paper PDF from openaccess.thecvf.com, and PubMed records. Blocked or unusable here: figshare.com and aimi.stanford.edu (not allowed, so **UNVERIFIABLE**); eutils.ncbi.nlm.nih.gov (403); www.ncbi.nlm.nih.gov/books (reCAPTCHA wall), so NBK IDs were confirmed through PubMed's StatPearls records (`AID - NBKxxxx [bookaccession]`); Mendeley file downloads (Cloudflare challenge; metadata API worked).

## 1. PAD-UFES-20 (10.17632/zr7vgbcyr2.1)

### Takeaway
VERIFIED: the licence is CC BY 4.0, the images are PNG, the download is about 3.59 GB (3 image zips plus metadata.csv), and the dataset has 2,298 images, 1,641 lesions and 1,373 patients. The GitHub-mirror metadata.csv used in the earlier notes is byte-identical to the official file (SHA-256 match), so the earlier face-region counts stand.

### Cited Findings
- Licence: "CC BY 4.0 – Creative Commons Attribution 4.0 International" (VERIFIED) — [Mendeley API record](https://data.mendeley.com/public-api/datasets/zr7vgbcyr2); [Mendeley page](https://data.mendeley.com/datasets/zr7vgbcyr2/1)
- Version 1, published 2020-07-07. Files: imgs_part_1.zip (1,245,184,680 B), imgs_part_2.zip (1,126,646,990 B), imgs_part_3.zip (1,220,565,093 B), metadata.csv (316,209 B). Total 3,592,712,972 B (about 3.6 GB / 3.35 GiB) (VERIFIED) — [Mendeley API](https://data.mendeley.com/public-api/datasets/zr7vgbcyr2)
- "All images are available in .png format". Images "have different sizes because they are collected using different smartphone devices". Metadata has "up to 26 features" in a CSV, one line per lesion image (VERIFIED) — [Mendeley API](https://data.mendeley.com/public-api/datasets/zr7vgbcyr2)
- "1,373 patients, 1,641 skin lesions, and 2,298 images". Bowen's disease is merged into SCC, giving 6 classes. "All BCC, SCC, and MEL are biopsy-proven", and about 58% overall are biopsy-proven. Collected by PAD at the Federal University of Espírito Santo, Brazil, with ethics approval nº 500002/478 and Plataforma Brasil nº 4.007.097 (VERIFIED) — [Mendeley API](https://data.mendeley.com/public-api/datasets/zr7vgbcyr2)
- Official metadata.csv SHA-256 (from the Mendeley API) is `14d145235cedb022548257acb0d84dcd949e2c916f65d2baa7c38ed5339e9527`. The GitHub mirror file hashes to the same value (computed here). Recount from it: BCC 845, ACK 730, NEV 244, SEK 235, SCC 192, MEL 52. Region FACE+NOSE+EAR+LIP = **824** images (BCC 429, ACK 177, SEK 110, SCC 57, NEV 44, MEL 7), 561 of them biopsied (VERIFIED by computation) — [mirror CSV](https://raw.githubusercontent.com/AnshulPundhir/VisualMetaGuidedSkinLesionClassification/main/PAD-UFES-20/metadata.csv)
- Citation (VERIFIED): Pacheco AGC, Lima GR, Salomão AS, Krohling B, Biral IP, de Angelo GG, et al. "PAD-UFES-20: A skin lesion dataset composed of patient data and clinical images collected from smartphones." *Data in Brief*. 2020;32:106221. doi:10.1016/j.dib.2020.106221. PMID 32939378 — [PubMed](https://pubmed.ncbi.nlm.nih.gov/32939378/). Dataset DOI 10.17632/zr7vgbcyr2.1.

### Inferences
- An earlier note had "430 BCC" face images. The verified count is 429 (FACE+NOSE+EAR+LIP).

### Gaps
- Per-image pixel resolutions were not checked, because the image zips were not downloaded.

## 2. Mendeley "Dermatological Images for Vitiligo Disease Dataset" (10.17632/wbvnkmbxbf.1)

### Takeaway
VERIFIED: 10,459 JPG images (4,127 healthy skin, 6,332 vitiligo), CC BY 4.0, "collected from various sources and merged". Every image filename carries a Roboflow export suffix (`.rf.<hash>.jpg`), so this is a Roboflow re-export.

### Cited Findings
- Description: "a total 10459 images where 2 classes are Healthy Skin and Vitiligo Disease … 4127 healthy skin and 6332 vitiligo disease images. These images were collected from various sources and merged into separate classes in a folder structure." Licence CC BY 4.0. Version 1, published 2025-08-26. Contributors: Md Samiul Islam, Tanzila Afrin, Azizul Abedin Azmi, Safa Islam. Institutions: Edith Cowan University; East West University (VERIFIED) — [Mendeley API](https://data.mendeley.com/public-api/datasets/wbvnkmbxbf); [page](https://data.mendeley.com/datasets/wbvnkmbxbf/1)
- File list: 10,459 .jpg plus 2 .txt, about 376 MB total. All 10,459 filenames contain `.rf.` (Roboflow export naming). Files sit in 6 folders of 4,587 / 3,813 / 884 / 861 / 162 / 152 images, which sum to the class totals (4,587+884+861 = 6,332 and 3,813+162+152 = 4,127), consistent with train/valid/test splits per class (VERIFIED by computation) — [Mendeley API](https://data.mendeley.com/public-api/datasets/wbvnkmbxbf)
- No labeller or clinical source is stated (VERIFIED absence in description).

### Inferences
- The contributor Azizul Abedin Azmi matches the owner of the Roboflow "Vitiligo Classification" project listed in the earlier notes, and the files use Roboflow naming. This strongly suggests the Mendeley set overlaps or derives from that Roboflow project and may include Roboflow augmentations. Deduplicate before combining, and do not treat it as clinically labelled.

### Gaps
- Folder names and the facial share were not read (folder IDs only), and image resolution was not checked.

## 3. SkinDisNet (10.17632/yj3md44hxg.2)

### Takeaway
VERIFIED: 6 classes (Atopic Dermatitis, Contact Dermatitis, Eczema, Scabies, Seborrheic Dermatitis, Tinea Corporis), 1,710 preprocessed 512×512 JPGs from 416 patients, plus 11,970 augmented images. Licence **CC BY-NC 4.0**. Images are smartphone photos taken during dermatologist consultations at two Bangladeshi medical colleges.

### Cited Findings
- Title "SkinDisNet: A Multi-Class Clinical Images and Metadata for Skin Disease". Version 2, published 2025-06-26. Licence CC BY-NC 4.0. Contributors: Marjia Sultana, Rakib Hossain Sajib, Iffat Ara Badhan, Mizu Ahmed, Moumita Yasmin Bushra. Institution: Begum Rokeya University (VERIFIED) — [Mendeley API](https://data.mendeley.com/public-api/datasets/yj3md44hxg); [page](https://data.mendeley.com/datasets/yj3md44hxg/2)
- "Six (Atopic Dermatitis, Contact Dermatitis, Eczema, Scabies, Seborrheic Dermatitis, and Tinea Corporis)". "Preprocessed Folder: 1710 images; Augmented Folder: 11970 images". Images are 512×512 JPG, with a CSV of 7 metadata attributes covering "416 patients and 1,710 skin disease images" (VERIFIED) — same source
- "Images were captured using smartphone cameras during the patients' consultations with dermatologists" at Rangpur Medical College (Rangpur) and Shahid Syed Nazrul Islam Medical College (Kishoreganj), Bangladesh (VERIFIED) — same source
- Files: SkinDisNet.zip (1.40 GB) and SkinDisNet_2.zip (1.38 GB), about 2.78 GB in total (VERIFIED) — same source

### Inferences
- Labels come from a dermatology-consultation setting, but the description does not say whether a dermatologist confirmed each label. Per-class counts and the body site are presumably in the CSV, which was not downloaded.

### Gaps
- Per-class counts and facial share were not checked: the zip and CSV are behind a Cloudflare challenge.

## 4. Other Mendeley candidates

### Takeaway
VERIFIED class lists and licences. **SkinDiseaseBD** (CC BY-NC 4.0) has contact dermatitis, vitiligo, eczema, tinea and scabies, but only 197 raw images. **32 Curated Categories** (CC BY 4.0) has AK, BCC, impetigo, tinea corporis, psoriasis, normal and others, but it is a re-upload of two Kaggle sets. **MCVSLD** (CC BY 4.0) covers only viral exanthems plus healthy skin. **6sjcrtg54p** (CC BY 4.0) has acne and eczema at 3 severity levels plus normal.

### Cited Findings
- **SkinDiseaseBD** (10.17632/9ggd3shdr7.3; v3 published 2026-04-13; University of Dhaka; CC BY-NC 4.0). Classes: Contact Dermatitis, Vitiligo, Eczema, Scabies, Tinea Ringworm. "1612 images (after augmentation)": Dermatitis 302, Eczema 381, Scabies 301, Tinea Ringworm 316, Vitiligo 312. Collected "directly from patients at the outpatient department of Faridpur Medical College". v2 added "197 raw images (i.e., before augmentation)" and 512×512 augmented images. Files: Raw_Images.zip 965 MB, Images_512x512_v2.zip 54 MB, Images_176x176_v1.zip 9 MB. Related article arXiv 2603.25229 (VERIFIED) — [Mendeley API](https://data.mendeley.com/public-api/datasets/9ggd3shdr7); [page](https://data.mendeley.com/datasets/9ggd3shdr7/3)
- **32 Curated Categories of Skin Disease Images** (10.17632/pgd42j3h5c.2; v2 published 2026-05-05; Kurnia Adi Cahyanto, Diponegoro University; CC BY 4.0). "Obtained from the websites https://www.kaggle.com/datasets/kelixo25/31-classes-of-skin-disease and https://www.kaggle.com/datasets/ahdasdwdasd/our-normal-skin". "Contain[s] clinical and dermatoscopy images". The 32 classes are: AK, BCC, Darier's, Dermatofibroma, Epidermolysis Bullosa Pruriginosa, Hailey-Hailey, Herpes Simplex, **Impetigo**, Larva Migrans, Borderline / Lepromatous / Tuberculoid Leprosy, Lichen Planus, Discoid Lupus, Melanoma, Molluscum Contagiosum, Mycosis Fungoides, Neurofibromatosis, Nevus, **Normal**, Confluent & Reticular Papillomatosis, Pediculosis Capitis, Pigmented Benign Keratosis, Pityriasis Rosea, Actinic Porokeratosis, **Psoriasis**, Seborrheic Keratosis, **SCC**, **Tinea Corporis**, Tinea Nigra, Tungiasis, Vascular Lesion. Single file 32_CSD.rar, 1.09 GB. Per-class counts are not stated (VERIFIED) — [Mendeley API](https://data.mendeley.com/public-api/datasets/pgd42j3h5c); [page](https://data.mendeley.com/datasets/pgd42j3h5c)
- **MCVSLD** (10.17632/dfztdtfsxz.1; published 2024-12-31; Daffodil International University; CC BY 4.0). Counts: HFMD 1,932; Monkeypox 3,408; Measles 660; Healthy 1,368; Chickenpox 900; Cowpox 792. One 168 MB zip. Related links: arXiv 2306.14169, PMC11183228, Sci Data 2018 (sdata2018161, HAM10000) (VERIFIED) — [Mendeley API](https://data.mendeley.com/public-api/datasets/dfztdtfsxz)
- **Multi-Class Skin Disease Image Dataset with Severity Levels** (10.17632/6sjcrtg54p.3; v3 published 2026-05-08; Bahria University; CC BY 4.0). It covers "Acne and Eczema categorized into three severity levels (Mild, Moderate, and Severe), along with Normal skin images and an additional Xyz class representing miscellaneous", in class-wise directories in Dataset.zip (618 MB). "Intended strictly for academic and research purposes". Counts and sources are not stated (VERIFIED) — [Mendeley API](https://data.mendeley.com/public-api/datasets/6sjcrtg54p)

### Inferences
- None of these sets contain melasma or rosacea. Facial-condition overlap: impetigo, tinea, psoriasis and AK/BCC/SCC in the 32-class set; vitiligo, tinea, contact dermatitis and eczema in SkinDiseaseBD; acne in 6sjcrtg54p. MCVSLD is not relevant except for its healthy class.
- The 32-class set has CC BY 4.0 on Mendeley, but its images come from Kaggle uploads of unknown provenance. Its upstream rights are therefore unverified, despite the Mendeley licence.
- SkinDiseaseBD's 1,612 images are augmented from 197 raw ones, so split by raw image to avoid leakage.

### Gaps
- The Kaggle upstream sources (kelixo25, ahdasdwdasd) were not checked: Kaggle is not on the allowlist.

## 5. MILK10k (ISIC)

### Takeaway
VERIFIED: licence **CC-BY-NC** (all 10,480 images), with 5,240 lesions × (1 clinical close-up + 1 dermoscopic). Counted from the official metadata CSV: **1,491 clinical close-up images with anatom_site_general = head/neck**, including **745 BCC, 213 SCC-family (140 invasive SCC + 58 SCC in situ + 15 keratoacanthoma), and 99 actinic keratosis**.

### Cited Findings
- DOI 10.34970/648456 (ISIC collection 425). "10480 images, each representing a paired clinical close-up and dermatoscopic image for 5240 lesions". "95.7% were biopsied or excised". Licence "CC-BY-NC". Described in 10.1016/j.jid.2025.06.1594. Contributors: Medical University of Vienna, Ankara University, University of Queensland, MSKCC, and an independent researcher in Skopje (VERIFIED) — [ISIC MILK10k DOI page](https://api.isic-archive.com/doi/milk10k/)
- milk10k.csv has 10,480 rows: 5,240 `clinical: close-up` and 5,240 `dermoscopic`. `copyright_license` = CC-BY-NC for all rows (VERIFIED by computation) — [milk10k.csv](https://isic-archive.s3.amazonaws.com/dois/10.34970-648456/milk10k.csv)
- Clinical close-up anatomic sites: head/neck 1,491; blank 1,956; lower extremity 1,046; upper extremity 739; oral/genital 8. `anatom_site_special` is blank for all head/neck rows, so face cannot be separated from scalp, ear or neck (VERIFIED by computation) — same CSV
- Head/neck clinical close-ups by diagnosis_3: BCC 745; SCC invasive 140; seborrheic keratosis 105; solar/actinic keratosis 99; nevus 93; melanoma in situ 70; SCC in situ 58; solar lentigo 51; melanoma invasive 43; lichen-planus-like keratosis 20; keratoacanthoma 15; other 52 (including 31 with blank diagnosis_3). Confirmation: 1,422 histopathology and 69 "single contributor clinical assessment" (VERIFIED by computation) — same CSV

### Inferences
- MILK10k head/neck clinical close-ups roughly double PAD-UFES-20's facial BCC count. Licensing is non-commercial, which suits an FYP. The 1,956 clinical images with a blank site may include more facial lesions.

### Gaps
- The MILK10k Benchmark (challenge test set, collection 424) was not counted.

## 6. ACNE04 (Wu et al., ICCV 2019)

### Takeaway
VERIFIED from the paper PDF: **1,457 images** with **18,983 lesion bounding boxes**, 4 Hayashi grades (mild 1–5 lesions, moderate 6–20, severe 21–50, very severe >50), annotated "by professional dermatologists". The "3,756" figure seen elsewhere is the **test-split lesion count**, not an image count.

### Cited Findings
- Paper: Wu X, Wen N, Liang J, Lai Y-K, She D, Cheng M-M, Yang J. "Joint Acne Image Grading and Counting via Label Distribution Learning." ICCV 2019. Affiliations: Nankai University, Beijing Tsinghua Changgung Hospital, Cardiff University — [CVF PDF](https://openaccess.thecvf.com/content_ICCV_2019/papers/Wu_Joint_Acne_Image_Grading_and_Counting_via_Label_Distribution_Learning_ICCV_2019_paper.pdf)
- "ACNE04 contains 1,457 images with 18,983 bounding boxes of lesions", split 80/20 into 1,165 training and 292 testing images. The dataset "provides the annotations of acne severity and the bounding boxes of lesions annotated by professional dermatologists" (VERIFIED) — same PDF
- Images "are collected by a digital camera with the consent of patients … taken at an approximately 70-degree angle from the front of patients", following the Hayashi criterion. "The experts manually annotate the images with our provided annotation tool" (VERIFIED) — same PDF
- Table 1 (train images / train lesions / test images / test lesions): Mild (1–5) 410 / 858 / 103 / 221; Moderate (6–20) 506 / 4,547 / 127 / 1,123; Severe (21–50) 146 / 3,857 / 36 / 890; Very severe (>50) 103 / 5,965 / 26 / 1,522; Total 1,165 / 15,227 / 292 / 3,756. Per-grade image totals: mild 513, moderate 633, severe 182, very severe 129 (VERIFIED; the sums are my arithmetic) — same PDF

### Inferences
- The grade imbalance is strong (mild + moderate = 79%). Even "mild" means 1–5 lesions, so ACNE04 has no clear-skin class.

### Gaps
- Image resolution and file format are not stated in the paper text extracted here. The licence ("free for academic usage") comes from the GitHub README, not the paper.

## 7. HAM10000 (doi:10.7910/DVN/DBW86T)

### Takeaway
VERIFIED: the Dataverse terms of use are **CC BY-NC 4.0**. From the official metadata (10,015 images): face 745, ear 56 and scalp 128 images, so **929 face+ear+scalp images (583 lesions)**. All are dermoscopic.

### Cited Findings
- The Dataverse dataset (version 4.0) terms field contains the full "Creative Commons Attribution-NonCommercial 4.0 International Public License". Files: HAM10000_images_part_1.zip (1.37 GB), part_2.zip (1.40 GB), HAM10000_metadata.tab, segmentations, and ISIC2018 Task 3 test images and ground truth (VERIFIED) — [Dataverse API](https://dataverse.harvard.edu/api/datasets/:persistentId/?persistentId=doi:10.7910/DVN/DBW86T); [Dataverse page](https://dataverse.harvard.edu/dataset.xhtml?persistentId=doi:10.7910/DVN/DBW86T)
- Counts from HAM10000_metadata (10,015 rows; columns lesion_id, image_id, dx, dx_type, age, sex, localization, dataset) (VERIFIED by computation) — [metadata file 4338392](https://dataverse.harvard.edu/api/access/datafile/4338392?format=original):
  - face (745): bkl 319, akiec 113, mel 104, bcc 101, nv 100, vasc 8
  - ear (56): nv 30, mel 17, bkl 6, akiec 3
  - scalp (128): nv 45, bkl 34, bcc 19, mel 14, akiec 14, vasc 2
  - neck (168, for reference): nv 81, bkl 31, mel 29, bcc 14, akiec 10, vasc 3
  - face+ear+scalp total 929: bkl 359, nv 175, mel 135, akiec 130, bcc 120, vasc 10
  - Face diagnoses are histopathology-confirmed for all akiec (113), mel (104) and bcc (101)

### Inferences
- HAM10000 adds about 130 AK/intraepithelial carcinoma and about 120 BCC head-region images. They are dermoscopic, so use them for pretraining or auxiliary data only, not for the phone-photo test set.

### Gaps
- None for the requested items.

## 8. Medical references (StatPearls, NCBI Bookshelf)

### Takeaway
VERIFIED NBK IDs via PubMed StatPearls records (`AID … [bookaccession]`) for 10 chapters. No standalone StatPearls chapter titled "Tinea Faciei" was found: use Tinea Corporis, or Tinea Barbae for the beard area.

### Cited Findings
- Seborrheic Dermatitis — NBK551707 (Tucker D, Syed HA, Masood S) — https://www.ncbi.nlm.nih.gov/books/NBK551707/ ; [PubMed 31869171](https://pubmed.ncbi.nlm.nih.gov/31869171/)
- Vitiligo — NBK559149 (Srivastava D, Sathe NC, Masood S) — https://www.ncbi.nlm.nih.gov/books/NBK559149/ ; [PubMed 32644575](https://pubmed.ncbi.nlm.nih.gov/32644575/)
- Impetigo — NBK430974 (Nardi NM, Schaefer TJ) — https://www.ncbi.nlm.nih.gov/books/NBK430974/ ; [PubMed 28613693](https://pubmed.ncbi.nlm.nih.gov/28613693/)
- Psoriasis — NBK448194 (Sathe NC, Shah M, Srivastava D) — https://www.ncbi.nlm.nih.gov/books/NBK448194/ ; [PubMed 28846344](https://pubmed.ncbi.nlm.nih.gov/28846344/)
- Basal Cell Carcinoma — NBK482439 (Puckett Y, Steele RB) — https://www.ncbi.nlm.nih.gov/books/NBK482439/ ; [PubMed 29494046](https://pubmed.ncbi.nlm.nih.gov/29494046/)
- Actinic Keratosis — NBK557401 (Marques E, Chen TM) — https://www.ncbi.nlm.nih.gov/books/NBK557401/ ; [PubMed 32491333](https://pubmed.ncbi.nlm.nih.gov/32491333/)
- Tinea Corporis — NBK544360 (Yee G, Syed HA, Al Aboud AM) — https://www.ncbi.nlm.nih.gov/books/NBK544360/ ; [PubMed 31335080](https://pubmed.ncbi.nlm.nih.gov/31335080/)
- Tinea Barbae (beard-area facial tinea, as an alternative) — NBK563204 — https://www.ncbi.nlm.nih.gov/books/NBK563204/ ; [PubMed 33085351](https://pubmed.ncbi.nlm.nih.gov/33085351/)
- Melasma — NBK459271 (Sathe NC, Launico MV) — https://www.ncbi.nlm.nih.gov/books/NBK459271/ ; [PubMed 29083744](https://pubmed.ncbi.nlm.nih.gov/29083744/)
- Contact Dermatitis — NBK459230 (Litchman G, Nair PA, Atwater AR) — https://www.ncbi.nlm.nih.gov/books/NBK459230/ ; [PubMed 29083649](https://pubmed.ncbi.nlm.nih.gov/29083649/). Note: "Allergic Contact Dermatitis" NBK532866 is marked **(Archived)**; a nursing version is NBK568684.
- Acne Vulgaris (bonus check of the earlier note) — NBK459173 (Saleh HM, Masood S, Schlessinger J) — https://www.ncbi.nlm.nih.gov/books/NBK459173/ ; [PubMed 29083670](https://pubmed.ncbi.nlm.nih.gov/29083670/)
- Note: "Plaque Psoriasis" NBK430879 is **(Archived)**, so cite NBK448194 instead.

### Inferences
- StatPearls chapters are revised often (record dates 2023–2026). Cite as "StatPearls [Internet]. Treasure Island (FL): StatPearls Publishing; [year]" with an access date.

### Gaps
- The Bookshelf pages themselves returned a reCAPTCHA here, so titles and IDs are confirmed via PubMed only. The Seborrheic Dermatitis chapter's record date is "2024 Jan". No StatPearls "Tinea Faciei" chapter was found by title search on PubMed, so treat its existence as UNVERIFIED (likely none).

## 9. GBD citations

### Takeaway
VERIFIED via PubMed: Chen et al., BJD 2022 (doi:10.1111/bjd.20882); Yakupu et al., Front Public Health 2023 (doi:10.3389/fpubh.2023.1145513); Karimkhani et al., JAMA Dermatol 2017 (doi:10.1001/jamadermatol.2016.5538).

### Cited Findings
- Chen H, Zhang TC, Yin XL, Man JY, Yang XR, Lu M. "Magnitude and temporal trend of acne vulgaris burden in 204 countries and territories from 1990 to 2019: an analysis from the Global Burden of Disease Study 2019." *Br J Dermatol*. 2022 Apr;186(4):673–683. doi:10.1111/bjd.20882. PMID 34758111. The abstract confirms 117.4 m incident cases (95% UI 103.0–133.7), **231.2 m prevalent cases (95% UI 208.2–255.5)**, 5.0 m DALYs, about 48% increase since 1990, ASR rising about 0.55%/yr, and a female ASR about 1.3× male (VERIFIED) — [PubMed 34758111](https://pubmed.ncbi.nlm.nih.gov/34758111/)
- Yakupu A, Aimaier R, Yuan B, Chen B, et al. "The burden of skin and subcutaneous diseases: findings from the global burden of disease study 2019." *Front Public Health*. 2023 Apr 17;11:1145513. doi:10.3389/fpubh.2023.1145513. PMID 37139398 (VERIFIED) — [PubMed 37139398](https://pubmed.ncbi.nlm.nih.gov/37139398/)
- Karimkhani C, Dellavalle RP, Coffeng LE, Flohr C, et al. "Global Skin Disease Morbidity and Mortality: An Update From the Global Burden of Disease Study 2013." *JAMA Dermatol*. 2017 May 1;153(5):406–412. doi:10.1001/jamadermatol.2016.5538. PMID 28249066 (VERIFIED) — [PubMed 28249066](https://pubmed.ncbi.nlm.nih.gov/28249066/)

### Inferences
- The earlier note's acne figures (231.2 m prevalent; BJD 186:673–683) are correct.

### Gaps
- Yakupu's headline numbers were not extracted (abstract truncated here). Figshare-hosted items (e.g., the melasma dataset licence) and the Stanford AIMI DDI terms remain **UNVERIFIABLE** in this session (hosts not allowed).
