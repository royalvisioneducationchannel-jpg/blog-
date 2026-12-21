# Deep-learning methodology, mobile deployment, and bias/safety for a smartphone facial skin-condition screening app

Research environment note: in this session WebFetch could not reach keras.io, arxiv.org, tensorflow.org or pmc.ncbi.nlm.nih.gov (these hosts are outside the session's allowed network domains). All findings below come from web-search result extracts of those and other pages. Items marked "[not re-verified this session]" are standard documentation facts that should be checked against the cited page before being quoted in the final report.

## Q1. Backbone comparison (MobileNetV2 / V3-Small / V3-Large / EfficientNet-B0 / Lite / V2-B0 / ResNet50) and published skin-disease results

### Takeaway
MobileNetV3-Large (about 5.4M params, about 217M MACs, 75.6% ImageNet top-1, about 51 ms on a Pixel 1 CPU per the Keras/paper table) is a sound, mobile-first choice. EfficientNet-B0 gives about 1.5 points more ImageNet accuracy at a similar parameter count (5.3M, 0.39B FLOPs, 77.1%) but costs more compute. ResNet50 (25.6M params, 98 MB) is a desktop or server baseline only. Published smartphone-image skin benchmarks (PAD-UFES-20) give lightweight-CNN accuracies of only about 70 to 75% on 6 classes. The FYP should expect modest absolute numbers and report macro metrics.

### Cited Findings
**ImageNet / efficiency numbers**
- MobileNetV3-Large checkpoints in Keras: `mobilenet_v3_large_1.0_224` = 217M MACs, 5.4M params, 75.6% top-1, 51.2 ms Pixel 1 CPU. `0.75_224` = 155M MACs, 4.0M params, 73.3%, 39.8 ms. `minimalistic_1.0_224` = 209M MACs, 3.9M params, 72.3%, 44.1 ms. — [TF Keras MobileNetV3Large docs (r2.5)](https://www.tensorflow.org/versions/r2.5/api_docs/python/tf/keras/applications/MobileNetV3Large.md.txt); [Keras 2 MobileNet docs](https://keras.io/2/api/applications/mobilenet)
- The Keras docs caution that these models are less efficient on CPU but much more performant on GPU/DSP. CPU-only latency can therefore mislead. — [TF Keras MobileNetV3Large docs](https://www.tensorflow.org/versions/r2.5/api_docs/python/tf/keras/applications/MobileNetV3Large.md.txt)
- MobileNetV3-Small in Keras: `mobilenet_v3_small_1.0_224` = 66M MACs, 2.9M params (including the classifier head), 68.1% top-1, 15.8 ms Pixel 1 CPU. An independent benchmark reports about 67.7% top-1, about 2.5M params and about 0.06 GFLOPs. — [TF Keras MobileNetV3Small docs](https://www.tensorflow.org/api_docs/python/tf/keras/applications/MobileNetV3Small); [Comparative Analysis of Lightweight CNNs, arXiv 2505.03303](https://arxiv.org/pdf/2505.03303)
- MobileNetV2 baseline: 0.3B FLOPs, 72.0% top-1, as listed in the EfficientNet paper's comparison. Other papers cite about 3.4 to 3.5M params, and the reported accuracy varies with the training recipe (for example 72.6% or 73.7%). — [Tan & Le 2019, EfficientNet, arXiv 1905.11946](https://arxiv.org/pdf/1905.11946)
- EfficientNet-B0: 5.3M params, 0.39B FLOPs, 77.1% top-1. That is about 0.77B operations if multiply and add are counted separately. — [Tan & Le 2019](https://arxiv.org/pdf/1905.11946); [Computer Vision Online explainer](https://computervisiononline.com/explains/efficientnet/)
- Keras applications table: ResNet50 = 74.9% top-1, 92.1% top-5, 25,636,712 params, 98 MB. EfficientNetB0 = 5,330,571 params, 29 MB, 77.1% top-1 (accuracy taken from a community copy of the table). Keras times inference as the average of 30 batches × 10 repetitions. — [Keras Applications](https://keras.io/api/applications/); [PMC reprint of Keras table](https://pmc.ncbi.nlm.nih.gov/articles/PMC9359848/table/tab2); [gist copy](https://gist.github.com/ogyalcin/052f2df49b3288e62086aa0e5fd25fcd)
- Primary papers to cite: Howard et al. 2019, "Searching for MobileNetV3" (ICCV), [arXiv 1905.02244](https://arxiv.org/abs/1905.02244). Sandler et al. 2018, "MobileNetV2" (CVPR), arXiv 1801.04381. Tan & Le 2019, "EfficientNet" (ICML), [arXiv 1905.11946](https://arxiv.org/abs/1905.11946). Tan & Le 2021, "EfficientNetV2", [arXiv 2104.00298](https://arxiv.org/pdf/2104.00298). He et al. 2016, "Deep Residual Learning" (CVPR), arXiv 1512.03385.

**Published skin-disease results with lightweight CNNs on clinical or smartphone images**
- PAD-UFES-20 contains 2,298 smartphone images (1,373 patients, 1,641 lesions, 6 diagnoses) taken on different devices, with varying resolutions and lighting. — [Pacheco et al. 2020, Data in Brief, PMC7479321](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC7479321/); [Mendeley Data](https://data.mendeley.com/datasets/zr7vgbcyr2/1)
- Oztel et al. 2023 ("Deep Learning-Based Skin Diseases Classification using Smartphones", *Advanced Intelligent Systems*) report 74.62% accuracy on 6-class PAD-UFES-20. Their comparison table lists MobileNetV2 = 70.00, EfficientNetB4 = 74.40 and DenseNet121 = 74.50, drawn from mixed prior sources. — [Wiley, DOI 10.1002/aisy.202300211](https://onlinelibrary.wiley.com/doi/full/10.1002/aisy.202300211)
- Fitzpatrick17k: the authors trained a CNN on 114 conditions and found the model was most accurate on skin types similar to those in its training data. — [Groh et al. 2021, CVPRW](https://openaccess.thecvf.com/content/CVPR2021W/ISIC/html/Groh_Evaluating_Deep_Neural_Networks_Trained_on_Clinical_Images_in_Dermatology_CVPRW_2021_paper.html)
- A 2025 preprint (MobileNetV3 + LSTM on DermNet) claims to outperform CNN and VGG baselines, but the extract gave no verifiable numbers. Treat it as a low-reliability preprint. — [Preprints.org 202508.0242](https://www.preprints.org/manuscript/202508.0242)
- Acne: ACNE04 (Wu et al., ICCV 2019) provides image-level severity grades and lesion counts. Its code and data are at github.com/xpwu95/ldl, "free for academic usage". The JAGC method reports 84.11% severity-grading accuracy (Papers with Code). Acne04-v2 is a re-annotated subset of 1,204 images with 32,443 lesion annotations. — [Wu et al. ICCV 2019](https://openaccess.thecvf.com/content_ICCV_2019/html/Wu_Joint_Acne_Image_Grading_and_Counting_via_Label_Distribution_Learning_ICCV_2019_paper.html); [GitHub xpwu95/ldl](https://github.com/xpwu95/ldl); [acne04v2](https://github.com/AIpourlapeau/acne04v2)
- A 2026 arXiv paper uses EfficientNet-B0 transfer learning with Grad-CAM for image-level acne severity grading. Its results were not extracted. — [arXiv 2607.26461](https://arxiv.org/pdf/2607.26461)

### Inferences
- For a Flutter app with on-device inference, MobileNetV3-Large at 224×224 is a defensible primary model. EfficientNet-B0 (or EfficientNet-Lite0, which drops squeeze-and-excitation and swish for quantization-friendliness) is the natural "accuracy" comparator. MobileNetV3-Small is a fallback for low-end Android phones, which are common in Pakistan. ResNet50 belongs only as an upper-bound or server-side (FastAPI) baseline.
- ImageNet top-1 differences of 1 to 2 points rarely decide results on small medical datasets. Data quality, leakage control and class balance dominate, so the team should benchmark 2 to 3 backbones under the same pipeline rather than choose from ImageNet tables alone.
- Paper numbers (Pixel 1 CPU) are not the team's device numbers. Latency should be measured on the target phones with the LiteRT benchmark tool or in-app timing.

### Gaps
- EfficientNet-Lite0 and EfficientNetV2-B0 ImageNet top-1, params and on-device latency could not be verified from accessible sources. Commonly quoted values (Lite0 about 75%, 4.7M params; V2-B0 about 78.7%, 7.1M params) need checking against the [TF EfficientNet-Lite README](https://github.com/tensorflow/tpu/tree/master/models/official/efficientnet/lite) and the Keras EfficientNetV2 page.
- No Core ML latency benchmarks were found for these backbones.
- No peer-reviewed paper was found that reports MobileNetV3 on a multi-class facial inflammatory dermatosis set (acne, rosacea, melasma and so on). Most FYP-style results on Kaggle and DermNet scrapes are unreviewed and likely leak duplicates.
- I did not verify the exact MobileNetV2 Keras row (commonly 71.3% top-1, 3,538,984 params).

## Q2. Preprocessing, training pipeline, evaluation, export and OOD handling

### Takeaway
Use 224×224 RGB input with framework-correct normalization. Crop to the face with MediaPipe so the model sees skin rather than background. Use geometric augmentation with only mild photometric jitter. Deduplicate (pHash plus embedding similarity) before a patient- or source-grouped split. Handle imbalance with class weights or focal loss. Fine-tune in two stages. Report macro-F1, balanced accuracy, per-class recall, a confusion matrix and ECE after temperature scaling. Export to LiteRT with float16 (safest) or full-int8 using a representative calibration set, and add a confidence- or OOD-based "unsure / see a doctor" output.

### Cited Findings
**Normalization and input size**
- torchvision MobileNetV3-Large (DEFAULT = IMAGENET1K_V2) transforms: resize to 232 (bilinear), center-crop to 224, rescale to [0, 1], then normalize with mean [0.485, 0.456, 0.406] and std [0.229, 0.224, 0.225]. The V1 weights resize to 256 instead. — [torchvision mobilenet_v3_large docs](https://docs.pytorch.org/vision/stable/models/generated/torchvision.models.mobilenet_v3_large.html)
- Keras MobileNetV3 includes preprocessing inside the model as a `Rescaling` layer (`include_preprocessing=True` by default). It therefore expects raw pixels in [0, 255], and `mobilenet_v3.preprocess_input` is a pass-through. Keras EfficientNet (B0 to B7) likewise expects [0, 255] float input with normalization built in. Keras MobileNetV2 `preprocess_input` scales to [-1, 1]. [not re-verified this session] — [Keras MobileNet docs](https://keras.io/api/applications/mobilenet/); [Keras EfficientNet docs](https://keras.io/api/applications/efficientnet/efficientnet_models/)

**Face detection and cropping**
- MediaPipe Face Landmarker chains BlazeFace short-range detection (a lightweight detector optimized for mobile GPU, 192×192 input), a face mesh producing 478 3D landmarks (256×256 input) and a blendshape model (52 scores). The detection-only task is MediaPipe Face Detector. — [MediaPipe Face Landmarker guide](https://developers.google.com/edge/mediapipe/solutions/vision/face_landmarker); [ai.google.dev mirror](https://ai.google.dev/mediapipe/solutions/vision/face_landmarker)

**Deduplication and leakage**
- Fitzpatrick17k contains duplicates, and the same lesion appears across train, validation and test partitions (Abhishek, Jain & Hamarneh, accepted at *Scientific Data* 2025). — [arXiv 2401.14497](https://arxiv.org/html/2401.14497v2); [SFU critique page](https://derm.cs.sfu.ca/critique/)
- CleanPatrick flagged about 21% of Fitzpatrick17k images as near-duplicates and about 22% as label errors. Self-supervised embedding methods beat perceptual hashing at near-duplicate detection. — [CleanPatrick, arXiv 2505.11034](https://arxiv.org/html/2505.11034)
- The recommended cleaning recipe is to detect duplicates, drop clusters with conflicting labels, keep one image per cluster, remove outliers and build disjoint splits. This reduced Fitzpatrick17k from 16,577 to 11,394 images. — [Hamarneh SFU slides](https://www.cs.sfu.ca/~hamarneh/ecopy/csdc2025.pdf)
- Bär et al. used FastDup to remove near-duplicates and irrelevant samples across six dermatology datasets. — [arXiv 2309.06961](https://arxiv.org/pdf/2309.06961v2)

**Calibration**
- Modern deep networks are miscalibrated. Temperature scaling (a single scalar fitted on held-out data) is often the most effective post-hoc fix and leaves accuracy unchanged. ECE is computed by binning predictions into equal-width confidence bins and taking a weighted accuracy-confidence gap. — [Guo et al. 2017, ICML, PMLR 70:1321-1330](https://proceedings.mlr.press/v70/guo17a.html); [arXiv 1706.04599](https://arxiv.org/abs/1706.04599)

**LiteRT quantization**
- Dynamic-range quantization: 4x smaller, 2 to 3x CPU speedup. Full-integer: 4x smaller, 3x+ speedup, runs on CPU, Edge TPU and microcontrollers. Float16: 2x smaller, with GPU acceleration. — [LiteRT post-training quantization](https://developers.google.com/edge/litert/models/post_training_quantization)
- Float16 has minimal accuracy loss but reduces latency less than fixed-point math. On CPU, float16 weights are dequantized to float32, while the GPU delegate runs float16 natively. — [LiteRT PTQ docs](https://developers.google.com/edge/litert/performance/post_training_quantization)
- Full-integer quantization needs a representative dataset of about 100 to 500 samples from training or validation data. Integer-only input and output can be enforced. Check accuracy after quantizing, and use quantization-aware training if the drop is too large. — [LiteRT PTQ docs](https://developers.google.com/edge/litert/models/post_training_quantization)

### Inferences
These are recommended practices, synthesized from the cited sources and standard ML practice.
- **Face crop pipeline.** Run MediaPipe Face Detector or Face Landmarker identically in training preprocessing (Python) and in the app (Flutter via a MediaPipe or ML Kit plugin, or on the FastAPI server). Crop the face bounding box with a 10 to 20% margin and resize to 224. The landmark mesh can optionally mask eyes, lips and hair, or extract cheek, forehead and chin patches.
- **Train/serve consistency.** Many public images (DermNet-style atlas close-ups) are not full faces, so the detector will fail on them. Keep those images as close-up crops during training, and add a "face not detected, move closer or retake" path in the app. Apply identical resizing and normalization in training and in the app. A mismatch, such as feeding [-1, 1] input to a Keras MobileNetV3 that already rescales internally, is a common silent bug.
- **Augmentation.** Flips, small rotations (±15 to 20°), RandomResizedCrop (scale about 0.7 to 1.0), mild brightness and contrast changes, and blur or JPEG-compression noise to mimic phone cameras are appropriate. Keep hue and saturation jitter small, because redness (rosacea, dermatitis), hyper- or hypopigmentation (melasma, vitiligo) and scale colour are diagnostic. Strong hue shifts can flip labels, for example making erythema look less red or depigmentation look like hyperpigmentation.
- **Splits.** Deduplicate first: pHash or dHash via `imagededup`, plus CNN-embedding cosine similarity for near-duplicates such as crops or resizes of the same atlas photo. Then split with `GroupShuffleSplit` or `StratifiedGroupKFold`, grouping by patient ID where available or by source page or duplicate cluster otherwise. Use a 70/15/15 split or 5-fold CV, given only a few hundred images per class. Hold one external source out entirely (for example, train on Kaggle or DermNet-derived data and test on SCIN or a team-collected set) to estimate real-world generalization.
- **Imbalance.** Start with inverse-frequency class weights, or focal loss (Lin et al. 2017, "Focal Loss for Dense Object Detection", ICCV, arXiv 1708.02002), plus a class-balanced sampler. Report macro metrics, not raw accuracy.
- **Transfer learning.** Stage 1 freezes the backbone and trains a new head (GAP, dropout 0.2 to 0.3, Dense softmax) at a learning rate of about 1e-3 for 10 to 20 epochs. Stage 2 unfreezes the top roughly 30 to 50% of layers at a learning rate of about 1e-5 to 1e-4 with cosine decay and early stopping on validation macro-F1. Keep BatchNorm layers frozen in inference mode when fine-tuning with small batches (Keras transfer-learning guide practice).
- **Metrics.** Report macro-F1, balanced accuracy (equal to mean per-class recall), per-class precision and recall, the confusion matrix, one-vs-rest ROC-AUC, top-3 accuracy (useful for a "possible conditions" UI) and ECE before and after temperature scaling. Break metrics down by Fitzpatrick or Monk skin-tone group where labels exist.
- **OOD / unknown handling.**
  - Threshold the temperature-scaled max-softmax probability (the Hendrycks & Gimpel 2017 baseline, arXiv 1610.02136; not verified this session) to return "uncertain, consult a dermatologist".
  - Add a "healthy / normal skin" class and possibly an "other / non-skin" class, trained on normal face images and non-face images.
  - Reject images where no face is detected.
  - An energy score or Mahalanobis distance on embeddings are stronger options.
- **Export.** Keras → `TFLiteConverter` → float16 first, as the safest accuracy option. Then try full-int8 with 100 to 500 representative training images and compare macro-F1 before and after. A PyTorch route is also possible via AI Edge Torch, ONNX or Core ML Tools for iOS, but it was not verified this session.

### Gaps
- I did not verify the `imagededup` library documentation (idealo) or its default hamming thresholds.
- I did not fetch the focal loss paper (Lin et al. 2017) or Cui et al. 2019 (class-balanced loss) in this session. They are cited from background knowledge with arXiv IDs.
- I found no published evidence quantifying how much colour jitter harms dermatology classification. The caution above is a reasoned inference.
- I did not verify that the Flutter MediaPipe plugin is available on both Android and iOS.

## Q3. Bias and safety: skin tone, demographics, label quality, regulatory framing

### Takeaway
Public dermatology image sets are dominated by light skin (Fitzpatrick I to II). Models lose substantial performance on dark skin (DDI: 27 to 36% ROC-AUC drop on diverse images), so a Pakistan-facing app (mostly Fitzpatrick III to V) must measure performance by skin tone and should prefer or add data such as SCIN, DDI and locally collected images. Labels from atlases or crowdsourcing differ in reliability from biopsy-confirmed labels and should be documented. The app must be framed as an educational screening tool, not a diagnosis. Under the FDA's January 2026 guidance, software that analyzes images to produce clinical findings remains a device, so claims and disclaimers matter.

### Cited Findings
**Skin-tone representation and performance gaps**
- Adamson & Smith 2018 (JAMA Dermatology 154(11):1247-1248, commentary) warned that ML skin-lesion tools may underperform on skin of color. They called for image repositories to include darker skin and compared the problem to under-representation in genomics, clinical trials and textbooks. — [PubMed 30073260](https://pubmed.ncbi.nlm.nih.gov/30073260/)
- Daneshjou et al. 2022 (*Science Advances*, Diverse Dermatology Images, DDI) is the first public, expertly curated, pathologically confirmed image set with diverse skin tones.
  - State-of-the-art dermatology AI models showed large ROC-AUC drops on DDI: 27 to 36% in the later arXiv version (29 to 40% in v1).
  - Performance was worse on dark skin and on uncommon diseases.
  - Dermatologists who label AI datasets also performed worse on dark skin.
  - Fine-tuning on DDI closed the light/dark gap.
  - The PubMed and PMC records give the issue differently (8(31) vs 8(32)), so check the publisher's record.
  - — [PubMed 35960806](https://pubmed.ncbi.nlm.nih.gov/35960806/); [PMC9374341](https://pmc.ncbi.nlm.nih.gov/articles/PMC9374341); [arXiv 2203.08807](https://arxiv.org/abs/2203.08807); [Stanford Medicine summary](https://med.stanford.edu/news/insights/2022/09/training-physicians-and-algorithms-in-dermatology-diversity.html)
- Fitzpatrick17k has 16,577 clinical images from two atlases (DermaAmin, Atlas Dermatologico), covering 114 conditions with 53 to 653 images each. The skin-type breakdown is 7,755 images of types I to II, 6,089 of III to IV, 2,168 of V to VI and 565 unknown. FST labels came from Scale AI and Centaur Labs annotators, not dermatologists. The trained model was most accurate on skin types similar to the training data. — [Groh et al. 2021, arXiv 2104.09957](https://arxiv.org/abs/2104.09957); [CVF open access PDF](https://openaccess.thecvf.com/content/CVPR2021W/ISIC/papers/Groh_Evaluating_Deep_Neural_Networks_Trained_on_Clinical_Images_in_Dermatology_CVPRW_2021_paper.pdf); [GitHub](https://www.github.com/mattgroh/fitzpatrick17k)
- SCIN (Google + Stanford, 2024):
  - Over 10,000 images of skin, nail and hair conditions, crowdsourced from US internet users via Google Search ads on mobile, with IRB-approved e-consent.
  - Dermatologist condition labels, dermatologist-estimated Fitzpatrick type (eFST) and layperson-estimated Monk Skin Tone (eMST).
  - About half of contributions include self-reported demographics.
  - More than 97.5% are genuine skin-condition images.
  - Compared with clinical datasets, its skin-type distribution is more balanced, with more FST 3 to 6. The authors caution that this may reflect differences in condition incidence and in willingness to contribute.
  - Hosted in GCS bucket `dx-scin-public-data`.
  - — [Google Research blog](https://research.google/blog/scin-a-new-resource-for-representative-dermatology-images/); [arXiv 2402.18545](https://arxiv.org/html/2402.18545v1); [GitHub google-research-datasets/scin](https://github.com/google-research-datasets/scin)
- Monk Skin Tone scale: 10 shades, developed by Ellis Monk with Google and released under CC BY 4.0. Fitzpatrick (1975) was designed to predict UV burn response in phototherapy, not to measure skin tone, and it under-represents darker skin. In a survey of 2,214 US participants, Fitzpatrick was perceived as less inclusive than the Monk and Fenty scales. — [Google blog on Monk scale research](https://blog.google/technology/research/ai-monk-scale-skin-tone-story/); [Google Research: Which skin tone measures are most inclusive?](https://research.google/pubs/which-skin-tone-measures-are-the-most-inclusive-an-investigation-of-skin-tone-measures-for-machine-learning/); [Consensus and Subjectivity of Skin Tone Annotation, arXiv 2305.09073](https://arxiv.org/html/2305.09073v3)

**Label quality**
- About 22% of Fitzpatrick17k images were flagged as label errors in CleanPatrick. — [arXiv 2505.11034](https://arxiv.org/html/2505.11034)
- DDI labels are histopathology-confirmed. — [PubMed 35960806](https://pubmed.ncbi.nlm.nih.gov/35960806/)
- SCIN labels come from dermatologists reviewing images, not biopsy confirmation. — [SCIN blog](https://research.google/blog/scin-a-new-resource-for-representative-dermatology-images/)
- PAD-UFES-20 is partly biopsy-confirmed, per its documentation. Its classes are lesions and cancers, not inflammatory facial dermatoses. — [PMC7479321](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC7479321/)

**Regulatory framing**
- The FDA updated its General Wellness and Clinical Decision Support (CDS) software guidances on 6 January 2026, superseding the 2019 and 2022 versions.
  - General wellness still requires both intended use for general wellness only and low risk.
  - Disease references or claims can trigger device oversight.
  - Under the CDS criteria, software that analyzes medical images to generate clinical findings remains a device.
  - — [Morgan Lewis, Feb 2026](https://www.morganlewis.com/de/blogs/asprescribed/2026/02/new-year-new-guidance-fda-revisits-wellness-and-cds-boundaries); [Faegre Drinker, Jan 2026](https://faegredrinker.com/en/insights/publications/2026/1/key-updates-in-fdas-2026-general-wellness-and-clinical-decision-support-software-guidance); [Jones Day, Jan 2026](https://www.jonesday.com/en/insights/2026/01/a-relaxing-2026-fda-updates-general-wellness-and-clinical-decision-support-software-guidance); [DLA Piper](https://www.dlapiper.com/en-at/insights/publications/2026/01/fda-updates-its-clinical-decision-support-and-general-wellness-guidances-key-points)

### Inferences
- For Pakistani users (mostly FST III to V), the largest risks are:
  - under-representation of brown skin in the training data;
  - erythema-based conditions (rosacea, dermatitis, psoriasis) looking violaceous or brown rather than red on darker skin, which leads to misclassification;
  - post-inflammatory hyperpigmentation being confused with melasma.
- Mitigations:
  - Annotate every image with a Fitzpatrick or Monk tone, using two raters and reporting agreement.
  - Report per-class and per-tone recall.
  - Prioritize SCIN (which has eFST and eMST), DDI and Fitzpatrick17k FST III to VI subsets.
  - If possible, collect a small consented local test set with a supervising dermatologist, which would be the strongest validation for the FYP.
- Other bias axes to document:
  - **Age.** Pediatric dominance in impetigo and atopic dermatitis images versus adult dominance in melasma and rosacea lets the model learn age cues as shortcuts.
  - **Sex.** Melasma is female-predominant.
  - **Image source.** Atlas close-ups differ from selfie-distance phone photos.
  - **Lighting and white balance.** Indoor tungsten and fluorescent light, and phone beauty filters.
  - **Watermarks.** DermNet watermarks can become a shortcut feature, so crop or mask them and check with Grad-CAM.
- Keep a provenance column for each image recording label source (biopsy-confirmed, dermatologist-labelled, crowd or non-expert, or scraped atlas caption).
- App framing:
  - Use "educational information / possible conditions to discuss with a doctor", not "diagnosis".
  - Show top-3 results with calibrated confidence and an "uncertain" state.
  - Always recommend professional consultation.
  - Add red-flag escalation, for example a changing pigmented lesion or bleeding sore leading to "see a dermatologist promptly".
  - Do not provide treatment or prescription advice.
  - Obtain informed consent and protect privacy for facial images, which are biometric data. Prefer on-device inference, and if images go to FastAPI, minimize retention.
- Even with disclaimers, an image-analysis app that names diseases would likely be treated as a medical device under the US framework. For an FYP this is acceptable as research or education, but it must not be marketed or deployed clinically without regulatory clearance.

### Gaps
- I found no source on Pakistan DRAP rules for software as a medical device, including whether DRAP's Medical Devices Rules 2017 cover standalone apps. This needs a targeted check on dra.gov.pk.
- I found no published skin-tone breakdown for Kaggle-hosted facial acne, rosacea or melasma datasets. They likely lack skin-tone labels.
- I did not retrieve the exact DDI ROC-AUC values per model (ModelDerm, DeepDerm, HAM10000-trained) or the image counts by tone. The paper (PMC9374341) has them.
- I did not retrieve exact SCIN Monk and FST percentages.

## Q4. Data licensing implications for an academic project

### Takeaway
CC BY-NC and CC BY-NC-SA data can generally be used for non-commercial academic training with attribution, and SA adds share-alike obligations for redistributed adaptations. "Research only" or "academic use" terms (for example ACNE04) allow the FYP but forbid commercial release. DermNet images are licensed CC BY-NC-ND 3.0 (NZ) for educational use with watermarks. No source addresses ML training, and ND (no derivatives) creates ambiguity, so the team should seek written permission or avoid redistributing DermNet-derived data. In every case, the team should not redistribute raw images in a public repo or the app bundle.

### Cited Findings
- DermNet's FAQ allows its watermarked images to be used in lectures and blogs under CC BY-NC-ND 3.0 (NZ) with credit to "DermNet New Zealand / dermnetnz.org". Commercial use requires a fee and an application. Some images are third-party and sublicensed. Misuse may lead to legal action under NZ jurisdiction. — [DermNet FAQ](https://dermnetnz.org:443/faq); [DermNet image licence](https://dermnetnz.org/image-licence); [DermNet terms](https://dermnetnz.org/terms); [image application form](https://dermnetnz.org/image-application-form)
- ACNE04 code and data are "free for academic usage; for other purposes contact Xiaoping Wu". — [GitHub xpwu95/ldl](https://github.com/xpwu95/ldl)
- The Monk Skin Tone scale is CC BY 4.0. — [Google blog / Wikipedia summary](https://blog.google/technology/research/ai-monk-scale-skin-tone-story/)
- The SCIN arXiv paper is CC BY 4.0. Its dataset licence terms are on GitHub and need checking. — [arXiv 2402.18545](https://arxiv.org/html/2402.18545v1); [GitHub scin](https://github.com/google-research-datasets/scin)

### Inferences
- **CC BY-NC.** OK for a university FYP, which is non-commercial, provided attribution is given in the report and in the app's About page. The model must not be monetized, for example with a paid app, ads or a startup spin-off, without re-licensing.
- **CC BY-NC-SA.** Same as BY-NC. In addition, if the team redistributes the curated combined dataset or modified images, it must use the same licence. Whether trained weights count as an adaptation is legally unsettled, so release weights for research use only and note the upstream licences.
- **"Research only" or "academic only".** Acceptable for the FYP. Note these terms in the dataset master table, and exclude these datasets if the app is later published on Play Store or App Store beyond academic demo use.
- **DermNet NZ and other copyrighted atlases (DermaAmin, Atlas Dermatologico, which underlie Fitzpatrick17k).** Kaggle "DermNet" scrapes are third-party redistributions whose licence may not match DermNet's terms. Safest practice is to:
  - cite DermNet;
  - use the images for internal training and evaluation only;
  - not republish images or derived crops;
  - email DermNet for permission (the application form route) if the dataset or app will be public.
  - Fitzpatrick17k distributes URLs and annotations rather than images, which leaves the copyright with the atlases.
- Facial photos are personal and biometric data. Any locally collected data needs written informed consent and university ethics (IRB) approval, and should be stored securely.

### Gaps
- I found no legal source specifically on whether training an ML model counts as a "derivative" under CC ND licences or NZ copyright law. This remains unresolved and is not legal advice.
- I did not verify the exact licence of the SCIN dataset itself (as distinct from the paper), DDI (which requires a Stanford AIMI data-use agreement per background knowledge, not verified this session) or PAD-UFES-20 (Mendeley Data, commonly CC BY 4.0, not verified this session).
