# Verification of Hugging Face and Roboflow Universe skin-condition datasets (checked 21 Dec 2026)

**Method.** Each Hugging Face dataset was checked against its live dataset card (`/raw/main/README.md`), the Hub API (`https://huggingface.co/api/datasets/{id}`, which gives gating, licence tag, `dataset_info` splits and the file list) and the file-tree API (`/api/datasets/{id}/tree/main?recursive=true`, used to count files per folder). No images were downloaded or opened. A fact marked **VERIFIED** was read on the live card or API on 2026-12-21. A fact marked **UNVERIFIED** was not.

**Roboflow Universe could NOT be verified.** Every universe.roboflow.com request from this session got HTTP 403 with a Cloudflare "Just a moment… Enable JavaScript and cookies" challenge page, for example on `alvin-afae5/face-skin-diseases-iq4xp`. The WebFetch tool could not resolve the host at all. I did not try to get around the bot challenge. As a result, **all Roboflow figures in the earlier notes are still UNVERIFIED (snippet-level only)**. To confirm them, someone has to open each page in a normal browser.

## Hugging Face datasets

### Takeaway
All the HF claims checked against the earlier notes held up, and a few were corrected or added to:
- **ACNE04 (Layered-Labs):** 1,457 images in 4 Hayashi grades. VERIFIED, and per-grade counts are now available.
- **Cuebot:** this is two separate packages, not one acne/rosacea/normal dataset. Neither asserts a licence.
- **Derm1M:** CC BY-NC 4.0, behind an automatic click-through gate.
- **SD-198 mirror:** 6,584 images, 198 classes, licence "unknown".
- **New find:** an untitled HF acne/rosacea/normal folder dataset (2,439 images) whose filenames point to DermNet NZ as the source.
- **Not on HF:** a search found no dataset for melasma, eczema, seborrheic dermatitis, dermatitis, hyperpigmentation or impetigo.

### Cited Findings

**Cuebot/skin-assessment-images-multisource-provenance-preserved**
- **URL:** https://huggingface.co/datasets/Cuebot/skin-assessment-images-multisource-provenance-preserved (VERIFIED)
- **Size:** 20,153 distinct images in 16 target classes, after SHA-256 de-duplication. The manifest has 21,052 rows, including 899 exact duplicates that were excluded. No augmentation: "Images were copied without pixel edits." (VERIFIED)
- **Per-class counts:** Acne 1,193; Cellulitis 1,155; Dark Spots/Hyperpigmentation 1,026; Eczema 2,278; Herpes 1,054; Impetigo 1,296; Normal Skin 1,198; Psoriasis 983; Rashes 1,203; Ringworm 994; Rosacea 1,210; Scabies 1,220; Skin Cancer 2,077; Urticaria/Hives 1,392; Vitiligo 832; Wrinkles 1,042. (VERIFIED) — [card](https://huggingface.co/datasets/Cuebot/skin-assessment-images-multisource-provenance-preserved)
- **Provenance:** (VERIFIED) — [card](https://huggingface.co/datasets/Cuebot/skin-assessment-images-multisource-provenance-preserved)
  - Kaggle `jhirshaikh/skin-assessment-dataset`, which displays a CC0 label; the card calls this "uploader declaration".
  - Kaggle DermNet mirror `shubhamgoel27/dermnet` (Eczema/Atopic Dermatitis mapped to Eczema; Urticaria).
  - PAD-UFES-20, BCC/SCC/melanoma only (CC BY 4.0, biopsy-proven).
  - Fitzpatrick17k: 171 Atlas Dermatologico images for Acne, Psoriasis and Vitiligo.
  - SCIN is not included.
- **Licence:** "No package-wide license is asserted". Per-source notes are in `source_license_metadata.csv`. The card says it is "not a clinically validated diagnostic benchmark". (VERIFIED)
- **Access and labels:** not gated; annotation is folder-level class labels; task tag image-classification. (VERIFIED, via the API)
- **Faces:** the card says nothing about whether images show faces. (UNVERIFIED)

**Cuebot/skin-assessment-13-class-filtered**
- **URL:** https://huggingface.co/datasets/Cuebot/skin-assessment-13-class-filtered (VERIFIED)
- **Size:** 14,543 images in 13 folders. It is a byte-for-byte filtered copy of Kaggle `jhirshaikh/skin-assessment-dataset` v1 (17,856 images, 16 folders), with Rashes (1,203), skin_cancer (1,010) and wrinkle (1,100) removed. Nothing was "relabeled, resized, augmented, balanced". (VERIFIED)
- **Per-class counts:** Eczema 1,192; Herpes 1,054; Impetigo 1,297; Psoriasis 908; Ringworm 1,025; Rosacea 1,211; Scabies 1,220; Vitiligo 795; acne 1,185; cellulitis 1,155; dark_spots or Hyperpigmentation 1,057; normal 1,240; urticaria_hives 1,204. (VERIFIED) — [card](https://huggingface.co/datasets/Cuebot/skin-assessment-13-class-filtered)
- **Licence and source:** no licence field is set. The Kaggle source "aggregates images from five other Kaggle datasets". The publisher says it has permission, but no permission documents are included. Use is "research and technical evaluation only". (VERIFIED)
- **Access:** not gated. (VERIFIED)
- **Faces:** not stated. (UNVERIFIED)
- **Correction to earlier notes:** the earlier notes mention one "Cuebot acne/rosacea/normal" dataset. Cuebot actually publishes **two** multi-class packages, both shown above. Neither is a 3-class acne/rosacea/normal set.

**Neperl/skin-disease-acne-rosacea-normal (new find)**
- **Mirrors:** https://huggingface.co/datasets/Neperl/skin-disease-acne-rosacea-normal. An identical file tree is at `nirjon001/skin-disease-acne-rosacea-normal`, and a similarly named copy at `TheKarna/skin-disease-acne-rosacea-normal`. (VERIFIED, via the tree API)
- **Size and splits:** 2,439 JPEGs in train/val/test folders. (VERIFIED, via the tree API)

  | Class | Train | Val | Test | Total |
  |---|---:|---:|---:|---:|
  | Acne | 460 | 99 | 99 | 658 |
  | Normal | 770 | 165 | 165 | 1,100 |
  | Rosacea | 476 | 102 | 103 | 681 |

- **Card and licence:** no README, no licence and no provenance. Not gated. (VERIFIED)
- **Source (inference):** filenames end in `__ProtectWyJQcm90ZWN0Il0_FocusFillWzI5NCwyMjIsIngiLDFd.jpeg` (VERIFIED). That looks like DermNet NZ's image-CDN naming, so the images are probably scraped DermNet NZ images, which are copyrighted (inference, UNVERIFIED).
- **Faces:** unknown. (UNVERIFIED)

**ACNE04 mirrors**
- **Layered-Labs/ACNE04:** https://huggingface.co/datasets/Layered-Labs/ACNE04 (VERIFIED)
  - **Size and grades:** 1,457 "facial acne photographs" on the 4-level Hayashi scale: mild (0) 513, moderate (1) 633, severe (2) 182, very_severe (3) 129. (VERIFIED)
  - **Annotations:** 18,983 lesion bounding boxes of a single acne class, from the original Pascal VOC files. (VERIFIED)
  - **Splits:** fold-0 split of 1,165 train / 292 test; all 5 CV folds are kept. No augmentation: "Nothing was re-annotated or re-graded". (VERIFIED)
  - **Provenance:** official release from github.com/xpwu95/LDL (`Classification.tar`, `Detection.tar`). (VERIFIED)
  - **Licence:** `other` / "acne04-academic-use-only"; "do not use this dataset for commercial purposes". Not gated. (VERIFIED) — [card](https://huggingface.co/datasets/Layered-Labs/ACNE04)
  - **Correction:** the earlier notes said Kaggle `jincyjis/acne04` is "named as the source of the HF mirror". The live card names the official xpwu95/LDL release instead. (VERIFIED)
  - **Faces:** the image feature is described as "The face photo." (VERIFIED)
  - The card also warns that other Hub ACNE04 mirrors are "incomplete (as few as 394 of the 1,457 images)" or drop the boxes. (VERIFIED, as a claim on the card)
- **ramadan01/ACNE04:** https://huggingface.co/datasets/ramadan01/ACNE04. Its README is byte-identical to Layered-Labs (diff was empty), with the same 1,457 rows and `license: other`, so it is a re-upload. Horoboy/ACNE04 and rashikhutwad14/ACNE04 also report 1,457 train rows and `license: other`. (VERIFIED, via the API)
- **ShaNewaz/acne04-3class:** gated (manual approval). Its classes are 0_mild, 1_moderate and 2_severe_or_worse, with train 3,000 / val 185 / test 186. 3,000 training images is more than ACNE04 contains, so the training split is probably augmented (inference). (VERIFIED, via the API) — [HF](https://huggingface.co/datasets/ShaNewaz/acne04-3class)

**redlessone/Derm1M**
- **URL:** https://huggingface.co/datasets/redlessone/Derm1M (VERIFIED)
- **Access:** `gated: auto`. The page says it is "publicly accessible, but you have to accept the conditions to access its files". You must log in and share your HF username and email; approval is automatic. (VERIFIED)
- **Licence:** CC BY-NC 4.0. The click-through text says it is for "non-commercial research purposes only… commercial use requires separate permission". (VERIFIED)
- **Size and content:** 1,029,761 image-text pairs from 403,563 unique images, covering 390 conditions in a 4-level ontology with 130 clinical concepts (paper arXiv 2503.14911). (VERIFIED)
- **Provenance:** the file list has IIYI.zip, edu.zip, note.zip, public.zip, pubmed.zip, reddit.zip, twitter.zip and youtube.zip, so it is web, social-media and education sourced (inference from file names). (VERIFIED, the file names) — [HF](https://huggingface.co/datasets/redlessone/Derm1M)
- **Annotation:** text captions plus ontology and concept labels, not bounding boxes. (VERIFIED, from the card summary)
- **Faces:** the facial share is unknown. (UNVERIFIED)

**resyhgerwshshgdfghsdfgh/SD-198**
- **URL:** https://huggingface.co/datasets/resyhgerwshshgdfghsdfgh/SD-198 (VERIFIED)
- **Content:** a single `sd-198.zip`; "198 different diseases… 6,584 images in total". (VERIFIED)
- **Licence and access:** `license: other`, `license_name: unknown`, with a link to the ECCV 2016 paper. Not gated. The uploader is anonymous. The last update was 2024-01-09. (VERIFIED)
- **Per-class counts and faces:** not given on the card. (UNVERIFIED)

**Other HF search results** (API search on acne, rosacea, melasma, eczema, seborrheic, dermatitis, hyperpigmentation, impetigo, vitiligo, "facial skin", "face skin", "skin disease")
- **No hits:** melasma, eczema, seborrheic, dermatitis, hyperpigmentation and impetigo each returned **zero** datasets. The vitiligo results are all non-image (knowledge-graph or benchmark) sets from `re-cep`. (VERIFIED)
- **khanusa/facial-skin-conditions:** 1,103 "real facial skin images" with **synthetic** Vietnamese descriptions and Q&A. No licence. (VERIFIED) — [HF](https://huggingface.co/datasets/khanusa/facial-skin-conditions)
- **UniDataPro/facial-skin-condition-dataset:** licence CC BY-NC-ND 4.0. The card describes "1,200+" facial images of 400 people. It is a commercial sample: the full data is on unidata.pro. (VERIFIED) — [HF](https://huggingface.co/datasets/UniDataPro/facial-skin-condition-dataset)
- **rudychandra/face_skin_disease:** an empty repository holding only `.gitattributes`. (VERIFIED)
- **34data/massive-skin-disease-acne-rosacea:** a single parquet file with no card. (VERIFIED)
- **Nexdata/Human_Facial_Skin_Defects_Data:** the API returned "Invalid username or password", so it is either private or removed. (VERIFIED, as not publicly accessible)

### Inferences
- **Acne:** for an FYP, Layered-Labs/ACNE04 is the cleanest facial acne source. It has documented provenance, a severity label and boxes, and no augmentation. It is for academic use only.
- **Rosacea and normal:** the 3-class Neperl set and both Cuebot packages are aggregated and probably include scraped atlas images (DermNet). Treat their licences as unclear. They are fine for an academic prototype, but not for anything distributed.
- **Gaps on HF:** HF adds nothing for melasma, seborrheic dermatitis or impetigo beyond the Cuebot aggregates (Impetigo 1,296; Dark Spots/Hyperpigmentation 1,026).

### Gaps
- Facial share: no card for Cuebot, Neperl, SD-198 or Derm1M states what fraction of images show faces. That would need inspecting the images.

## Roboflow Universe projects

### Takeaway
None of these could be checked on the live pages: the site returned a 403 Cloudflare challenge to this session. Every Roboflow figure stays UNVERIFIED, as in the earlier snippet-based notes.

### Cited Findings
- **Challenge page:** a plain request to https://universe.roboflow.com/alvin-afae5/face-skin-diseases-iq4xp returned HTTP 403 with the page title "Just a moment..." ("Enable JavaScript and cookies to continue"). (VERIFIED, as the access failure)
- **Projects still UNVERIFIED** (claims from the earlier notes, not re-checked):

  | Project | URL | Earlier claim |
  |---|---|---|
  | Face Skin Diseases | https://universe.roboflow.com/alvin-afae5/face-skin-diseases-iq4xp | acne, eksim, herpes, panu, rosacea; about 498 images |
  | facial disease | https://universe.roboflow.com/krison/facial-disease | 4,661 images |
  | Face_Disease_Detect | https://universe.roboflow.com/chanathip-ay45p/face_disease_detect | 13,363 images |
  | melasma segmentation | https://universe.roboflow.com/melasma-ne9vc/melasma-segmentation-z3raq | 1,405 images |
  | AliRHo Pigmentation Melasma Dark Spots | https://universe.roboflow.com/alirho/pigmentation-melasma-dark-spots-436l2-cybdd | 819 images |
  | melasma_detection | https://universe.roboflow.com/artificial-future-technology/melasma_detection | 308 images |
  | akash melasma/acne/wrinkle | https://universe.roboflow.com/akash-6ybc7/skin-problems-detection-jp4jv-8smaj | 1,846 images |
  | Vitiligo Classification | https://universe.roboflow.com/azizul-abedin-azmi-uwbiw/vitiligo-classification-kcq5o | 4,859 images |
  | Viti main | https://universe.roboflow.com/skin-desease/viti-main-39iw5 | 93 images |
  | Impetigo | https://universe.roboflow.com/cd6699/impetigo-m87df | impetigo project |

- **Seborrheic dermatitis project:** I could not identify which project (about 870 images) the earlier notes meant, and it is not checked.

### Inferences
- **Augmentation:** Roboflow Universe counts are usually "images in the latest version", which often includes augmented copies. Until each page's version or "raw" count is seen, treat the larger figures (13,363; 4,859; 4,661) as possibly inflated by augmentation.

### Gaps
- **Unchecked fields:** original vs augmented counts, class lists and per-class counts, licence (Roboflow projects usually show CC BY 4.0, but this was not seen), annotation type and whether images show faces. All of these remain unverified for every Roboflow project.
- **Needed to close the gap:** someone checks the pages in a normal browser, or the session gets an allowed route. I deliberately did not get around the Cloudflare challenge.
