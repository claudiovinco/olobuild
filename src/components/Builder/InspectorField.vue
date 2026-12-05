<template>
  <div>
    <!-- Dynamic-capable field -->
    <DynamicFieldToggle
      v-if="allowDynamic && tileId"
      :field="field"
      :tileId="tileId"
      :dynamic="dynamic"
      @update:dynamic="onDynamicUpdate"
    >
      <component :is="fieldComponent" v-bind="fieldProps" @update:modelValue="$emit('update:modelValue', $event)" @update:attachmentId="$emit('update:attachmentId', $event)" />
    </DynamicFieldToggle>

    <!-- Non-dynamic field (original behavior) -->
    <template v-else>
      <!-- Separator — now handled by CollapseSection in BuilderInspector -->
      <template v-if="field.type === 'separator'" />

      <!-- Description: spiegazione, no input. Mai in linea (regola utente 1 ott 2026):
           dentro una sezione va nella (i) accanto al titolo della sezione (registrata via
           inject, qui non si disegna niente); fuori da una sezione resta una riga con la (i). -->
      <div v-else-if="field.type === 'description' && !sezioneInfo" class="olo-desc-row">
        <InfoTip :testo="testoDescrizione" :titolo="field.label ? t(field.label) : t('Come funziona')" />
        <span class="olo-desc-row-label">{{ field.label ? t(field.label) : t('Come funziona') }}</span>
      </div>
      <template v-else-if="field.type === 'description'" />

      <template v-else>
      <!-- Layout INLINE compatto: per i campi numerici a dominio noto (range/number)
           la label sta a sinistra e il controllo compatto a destra, così un numero
           1–100 non occupa più una riga intera. Lo slider compare nel popover al
           focus (NumberScrubber). Escluso per hoverable o field.layout==='block'. -->
      <div v-if="renderInline" :class="inlineFill ? 'olo-field-inline-fill' : 'olo-field-inline'">
        <label class="olo-fi-label" :title="etichetta.testo">
          <span class="olo-fi-text">{{ etichetta.testo }}</span>
          <InfoTip v-if="field.description" class="olo-field-info" :testo="t(field.description)" :titolo="etichetta.testo" />
          <span
            v-if="field.responsive && respBp !== 'desktop'"
            class="mb-text-[9px] mb-bg-primary-700 mb-text-primary-200 mb-px-1.5 mb-py-0.5 mb-rounded mb-font-medium mb-ml-1"
            :title="t('Stai modificando questo breakpoint — cambia dispositivo dalla barra in alto')"
          >{{ t(respBreakpoints.find(b => b.key === respBp)?.label) }}</span>
        </label>
        <div class="olo-fi-control">
          <!-- compatti (controllo a destra) -->
          <FieldRange
            v-if="field.type === 'range'"
            compact
            :modelValue="effectiveValue"
            :min="field.min || 0"
            :max="field.max || 100"
            :step="field.step || 1"
            :unit="unitaCampo"
            :defaultValue="fieldDefaultValue"
            :placeholder="field.responsive && respBp !== 'desktop' ? t('Eredita') : (field.placeholder || '')"
            @update:modelValue="onFieldUpdate($event)"
          />
          <FieldToggle
            v-else-if="field.type === 'toggle'"
            :modelValue="effectiveValue"
            @update:modelValue="onFieldUpdate($event)"
          />
          <NumberScrubber
            v-else-if="field.type === 'number'"
            :modelValue="effectiveValue"
            :min="field.min ?? null"
            :max="field.max ?? null"
            :step="field.step ?? 1"
            :unit="unitaCampo"
            :defaultValue="fieldDefaultValue"
            :placeholder="field.responsive && respBp !== 'desktop' ? t('Eredita') : (field.placeholder || '')"
            emitAs="string"
            @update:modelValue="onFieldUpdate($event)"
          />
          <!-- fill (il controllo riempie la parte destra) -->
          <!-- Stili tipografici globali: il select da solo elencava set che dal
               builder non c'era modo di creare. Questo è il percorso INLINE:
               il campo compatto passa di qui, non dal ramo generico più sotto. -->
          <div v-else-if="field.type === 'select' && field.optionsSource === 'globalTypography'" class="mb-flex mb-gap-1 mb-items-center mb-flex-1 mb-min-w-0">
            <FieldSelect
              class="mb-flex-1 mb-min-w-0"
              :modelValue="effectiveValue"
              :options="resolvedOptions"
              :ui="field.ui || 'auto'"
              @update:modelValue="onFieldUpdate($event)"
            />
            <button
              type="button"
              class="olo-new-style-btn"
              :title="t('Gestisci gli stili tipografici globali')"
              @click="openTypography"
            >
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            </button>
          </div>
          <FieldSelect
            v-else-if="field.type === 'select'"
            :modelValue="effectiveValue"
            :options="resolvedOptions"
            :ui="field.ui || 'auto'"
            :campo="campoSelect"
            @update:modelValue="onFieldUpdate($event)"
          />
          <FieldColor
            v-else-if="field.type === 'color'"
            :modelValue="effectiveValue"
            @update:modelValue="onFieldUpdate($event)"
          />
          <FieldLink
            v-else-if="field.type === 'link'"
            :modelValue="effectiveValue"
            :placeholder="field.placeholder || ''"
            :types="field.linkTypes || ''"
            @update:modelValue="onFieldUpdate($event)"
          />
          <FieldFontFamily
            v-else-if="field.type === 'font-family'"
            :modelValue="effectiveValue"
            @update:modelValue="onFieldUpdate($event)"
          />
          <FieldUnit
            v-else-if="field.type === 'unit'"
            :modelValue="effectiveValue"
            :units="field.units"
            :min="field.min"
            :max="field.max"
            :step="field.step"
            :placeholder="field.placeholder || ''"
            @update:modelValue="onFieldUpdate($event)"
          />
          <FieldDatetime
            v-else-if="field.type === 'datetime'"
            :modelValue="effectiveValue"
            @update:modelValue="onFieldUpdate($event)"
          />
          <FieldDate
            v-else-if="field.type === 'date'"
            :modelValue="effectiveValue"
            @update:modelValue="onFieldUpdate($event)"
          />
          <FieldTime
            v-else-if="field.type === 'time'"
            :modelValue="effectiveValue"
            @update:modelValue="onFieldUpdate($event)"
          />
          <FieldText
            v-else
            :modelValue="effectiveValue"
            @update:modelValue="onFieldUpdate($event)"
            @confirm="$emit('confirm', $event)"
          />
        </div>
      </div>

      <template v-else>
      <!-- Label + occhio hover + badge breakpoint. Lo switch device NON è qui:
           il dispositivo si cambia dalla barra in alto (builderStore.viewMode) e
           questo campo segue automaticamente quel breakpoint. Niente duplicati. -->
      <template v-if="field.responsive || field.hoverable">
        <div class="mb-flex mb-items-center mb-justify-between mb-mb-1">
          <label class="mb-block mb-text-xs mb-font-medium mb-text-gray-400">
            {{ etichetta.testo }}
          </label>
          <div class="mb-flex mb-items-center mb-gap-1">
            <!-- Toggle Normale/Hover (sostituisce la vecchia icona "occhio"). Pilota la
                 stessa `hoverOpen`: "Hover" apre il controllo della variante hover qui sotto.
                 Classe dedicata .olo-hover-seg (NON Tailwind arbitrario [#hex]: il JIT non
                 lo genera in modo affidabile) → stessa grafica di .olo-es-seg/.olo-bs-seg. -->
            <div
              v-if="field.hoverable"
              class="olo-hover-seg"
              role="tablist"
              :aria-label="t('Stato Normale o Hover')"
            >
              <button
                type="button" role="tab" :aria-selected="!hoverOpen ? 'true' : 'false'"
                :class="{ on: !hoverOpen }"
                @click="hoverOpen = false"
              >{{ t('Normale') }}</button>
              <button
                type="button" role="tab" :aria-selected="hoverOpen ? 'true' : 'false'"
                :class="{ on: hoverOpen }"
                @click="hoverOpen = true"
              >
                {{ t('Hover') }}
                <span v-if="hasHoverValue" class="olo-hover-seg-dot"></span>
              </button>
            </div>
            <span
              v-if="field.responsive && respBp !== 'desktop'"
              class="mb-text-[9px] mb-bg-primary-700 mb-text-primary-200 mb-px-1.5 mb-py-0.5 mb-rounded mb-font-medium"
              :title="t('Stai modificando questo breakpoint — cambia dispositivo dalla barra in alto')"
            >
              {{ t(respBreakpoints.find(b => b.key === respBp)?.label) }}
            </span>
          </div>
        </div>
      </template>
      <label v-else-if="field.type !== 'typography' && field.type !== 'slide-dagli-articoli' && !field.reveal" class="mb-block mb-text-xs mb-font-medium mb-text-gray-400 mb-mb-1">
        {{ etichetta.testo }}
        <InfoTip v-if="field.description" class="olo-field-info" :testo="t(field.description)" :titolo="etichetta.testo" />
      </label>
      <!-- Campi che l'etichetta la disegnano da sé: la (i) sta sopra, allineata a destra. -->
      <div v-else-if="field.description && !field.reveal" class="olo-field-info-row">
        <InfoTip class="olo-field-info" :testo="t(field.description)" :titolo="t(field.label || '')" />
      </div>

      <FieldToggle
        v-if="field.type === 'toggle'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldColor
        v-else-if="field.type === 'color'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <!-- Select degli stili tipografici globali: elencava set che dal builder
           non c'era modo di creare. Accanto ora c'è il pulsante che apre il
           pannello di gestione, senza passare da wp-admin. -->
      <div v-else-if="field.type === 'select' && field.optionsSource === 'globalTypography'" class="mb-flex mb-gap-1 mb-items-center">
        <FieldSelect
          class="mb-flex-1 mb-min-w-0"
          :modelValue="effectiveValue"
          :options="resolvedOptions"
          :ui="field.ui || 'auto'"
          @update:modelValue="onFieldUpdate($event)"
        />
        <button
          type="button"
          class="olo-new-style-btn"
          :title="t('Gestisci gli stili tipografici globali')"
          @click="openTypography"
        >
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          <span>{{ t('Nuovo stile') }}</span>
        </button>
      </div>

      <FieldSelect
        v-else-if="field.type === 'select'"
        :modelValue="effectiveValue"
        :options="resolvedOptions"
        :ui="field.ui || 'auto'"
        :campo="campoSelect"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldRange
        v-else-if="field.type === 'range'"
        :modelValue="effectiveValue"
        :min="field.min || 0"
        :max="field.max || 100"
        :step="field.step || 1"
        :unit="unitaCampo"
        :defaultValue="fieldDefaultValue"
        :placeholder="field.responsive && respBp !== 'desktop' ? t('Eredita') : (field.placeholder || '')"
        @update:modelValue="onFieldUpdate($event)"
      />

      <!--
        Padding e margine usano lo STESSO controllo del pannello «Spazi & Bordi»
        (FieldBox in modalita' lati): icona, collega/scollega, cursore, selettore
        d'unita' e i quattro riquadri con l'icona del lato. Prima qui c'era
        FieldSpacing — quattro caselle con le scritte «Sopra/Destra/Sotto/Sinistra»
        e nessuna unita' — quindi la stessa identica regolazione aveva due facce a
        seconda del pannello che aprivi. Il valore salvato non cambia: numero
        quando i lati sono collegati, {top,right,bottom,left} quando sono separati,
        entrambi gia' accettati dagli helper PHP e JS.
      -->
      <FieldBox
        v-else-if="field.type === 'spacing'"
        mode="sides"
        preview="none"
        :modelValue="effectiveValue"
        :sliderMax="Number(field.max ?? 200)"
        :allowNegative="Number(field.min) < 0"
        :sliderMin="Number(field.min) < 0 ? Number(field.min) : null"
        :units="unitaCampo ? [unitaCampo] : ['px']"
        :defaultUnit="unitaCampo || 'px'"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldBox
        v-else-if="field.type === 'border-radius'"
        :modelValue="effectiveValue"
        mode="corners"
        :units="unitaCampo ? [unitaCampo] : ['px']"
        :defaultUnit="unitaCampo || 'px'"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldBorder
        v-else-if="field.type === 'border'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <!-- Punto focale grafico (object-position): riceve immagine + frame del fratello
           dallo stesso settings per disegnare il ritaglio reale. Senza contesto degrada
           elegante. Emette la STESSA stringa CSS (keyword o '%') → nessuna migrazione dati.
           Con field.reveal il pad (alto ~270px) resta nascosto dietro un pulsante e si apre
           on-demand: utile dove la tile è già densa o ha immagini multiple (punto focale globale). -->
      <template v-else-if="field.type === 'object-position'">
        <!-- La (i) accanto al pulsante, sulla stessa riga: sopra, da sola, sembrava un controllo perso (16 nov 2026). -->
        <div v-if="field.reveal" class="olo-reveal-riga">
        <button
          type="button"
          class="olo-reveal-btn"
          :class="{ 'is-open': revealOpen }"
          :aria-expanded="revealOpen ? 'true' : 'false'"
          @click="revealOpen = !revealOpen"
        >
          <svg class="olo-reveal-chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
          <span>{{ revealOpen ? t('Nascondi punto focale') : (t(field.label).toLowerCase() === t('punto focale').toLowerCase() ? t(field.label) : (t(field.label) + ' — ' + t('punto focale'))) }}</span>
          <span v-if="!revealOpen && hasNonDefaultValue" class="olo-reveal-dot" :title="t('Posizione personalizzata')"></span>
        </button>
        <InfoTip v-if="field.description" class="olo-field-info" :testo="t(field.description)" :titolo="t(field.label || '')" />
        </div>
        <FieldObjectPosition
          v-if="!field.reveal || revealOpen"
          :class="{ 'olo-reveal-body': field.reveal }"
          :modelValue="effectiveValue"
          :image-src="objectPositionContext.imageSrc"
          :frame-ratio="objectPositionContext.frameRatio"
          :object-fit="objectPositionContext.objectFit"
          @update:modelValue="onFieldUpdate($event)"
        />
      </template>

      <FieldEditor
        v-else-if="field.type === 'editor'"
        :modelValue="effectiveValue"
        :mode="field.mode || 'inline'"
        :strumenti="field.strumenti || null"
        :a-capo="!!field.aCapo"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldImage
        v-else-if="field.type === 'image'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
        @update:attachmentId="$emit('update:attachmentId', $event)"
      />

      <FieldLink
        v-else-if="field.type === 'link'"
        :modelValue="effectiveValue"
        :placeholder="field.placeholder || ''"
        :types="field.linkTypes || ''"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldMedia
        v-else-if="field.type === 'media'"
        :modelValue="effectiveValue"
        :accept="mediaAccept"
        @update:modelValue="onFieldUpdate($event)"
        @update:attachmentId="$emit('update:attachmentId', $event)"
      />

      <FieldLottiePicker
        v-else-if="field.type === 'lottie_picker'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <!-- Slide dagli articoli del Pro Slider (1.4.1457): la stessa ricerca della «Sorgente dinamica», salvata nelle
           impostazioni della tile; la slide modello si ripete una volta per ogni contenuto trovato. -->
      <template v-else-if="field.type === 'slide-dagli-articoli'">
        <DynamicQueryPanel
          :query="(effectiveValue && typeof effectiveValue === 'object') ? effectiveValue : {}"
          :itemFields="[]"
          :origins="['posts']"
          :etichetta="field.label"
          @update:query="onFieldUpdate({ ...$event, modello: (effectiveValue && effectiveValue.modello) || 1 })"
        />
        <label v-if="effectiveValue && effectiveValue.enabled" class="if-modello">
          <span class="if-modello-et">{{ t('Solo articoli con la foto') }}</span>
          <FieldToggle :model-value="!!effectiveValue.solo_con_foto" @update:model-value="onFieldUpdate({ ...effectiveValue, solo_con_foto: !!$event })" />
        </label>
        <!-- 1.4.1517: una slide modello che ha anche altro (il marchio, un testo fisso) può restare quando non c'è niente -->
        <div v-if="effectiveValue && effectiveValue.enabled" class="if-modello">
          <span class="if-modello-et">{{ t('Senza articoli tieni la slide') }}<InfoTip :titolo="t('Senza articoli tieni la slide')" :testo="t('Se la ricerca non trova niente la slide modello resta, senza i livelli coi dati dell’articolo e senza gli altri livelli del loro Gruppo (un riquadro, un fondo, un titoletto); spento, sul sito la slide non c’è.')" /></span>
          <FieldToggle :model-value="effectiveValue.senza_contenuti === 'tieni'" @update:model-value="onFieldUpdate({ ...effectiveValue, senza_contenuti: $event ? 'tieni' : 'togli' })" />
        </div>
        <div v-if="effectiveValue && effectiveValue.enabled" class="if-modello">
          <label class="if-modello-et">{{ t('Slide modello') }}<InfoTip :titolo="t('Slide modello')" :testo="t('Sul sito questa slide si ripete una volta per ogni articolo trovato, al suo posto; le altre slide restano dove sono. Nei suoi livelli metti i dati dell’articolo coi pulsanti dell’editor (Dato, Foto dell’articolo, Link dell’articolo).')" /></label>
          <NumberScrubber
            :modelValue="effectiveValue.modello || 1"
            :min="1" :max="Math.max(1, (tileSettings && tileSettings.slides ? tileSettings.slides.length : 1))" :step="1" :defaultValue="1"
            emitAs="number"
            :ariaLabel="t('Slide modello')"
            @update:modelValue="onFieldUpdate({ ...effectiveValue, modello: $event || 1 })"
          />
        </div>
      </template>

      <!-- Galleria dagli articoli (1.4.585): stessa «Sorgente dinamica» dei ripetitori; le voci da
           mappare le dichiara la tile (dynamicItemFields), la query salva quale campo riempie. -->
      <template v-else-if="field.type === 'gallery' && field.supportsDynamic && tileId">
        <DynamicQueryPanel
          :query="dynamic?._query || {}"
          :itemFields="field.dynamicItemFields || []"
          :itemMap="dynamic?._itemMap || {}"
          :origins="field.dynamicOrigins || null"
          @update:query="emit('update:dynamic', { _query: { ...$event, items_key: field.key } })"
          @update:itemMap="emit('update:dynamic', { _itemMap: $event })"
        />
        <div v-if="dynamic?._query?.enabled" class="if-dynamic-info">
          {{ t('&#9889; Sorgente dinamica accesa: le voci vengono dalla scelta qui sopra') }}
        </div>
        <FieldGallery
          v-else
          :modelValue="effectiveValue"
          :righe-extra="!!field.righeExtra"
          :categoria="!!field.categoria"
          :link-voce="!!field.linkVoce"
          :misura-voce="!!field.misuraVoce"
          :card-testo="!!field.cardTesto"
          :durata-voce="!!field.durataVoce"
          :nota-voce="!!field.notaVoce"
          :punto-focale="field.puntoFocale !== false"
          :fit-galleria="contestoGalleria.fit"
          :posizione-galleria="contestoGalleria.pos"
          @update:modelValue="onFieldUpdate($event)"
        />
      </template>

      <FieldGallery
        v-else-if="field.type === 'gallery'"
        :modelValue="effectiveValue"
        :righe-extra="!!field.righeExtra"
        :categoria="!!field.categoria"
        :link-voce="!!field.linkVoce"
        :misura-voce="!!field.misuraVoce"
          :card-testo="!!field.cardTesto"
          :durata-voce="!!field.durataVoce"
          :nota-voce="!!field.notaVoce"
        :punto-focale="field.puntoFocale !== false"
        :fit-galleria="contestoGalleria.fit"
        :posizione-galleria="contestoGalleria.pos"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldIcon
        v-else-if="field.type === 'icon'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldTextarea
        v-else-if="field.type === 'textarea'"
        :modelValue="effectiveValue"
        :righeDa="field.righeDa || ''"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldMegaPanelMap
        v-else-if="field.type === 'megapanel-map'"
        :modelValue="effectiveValue"
        :vuoto="field.vuoto || ''"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldMappaStati
        v-else-if="field.type === 'mappa-stati'"
        :modelValue="effectiveValue"
        :tileSettings="tileSettings"
        @update:modelValue="onFieldUpdate($event)"
      />

      <!-- I dati della Tabella in una finestra a griglia; gli allineamenti delle colonne sono un'altra chiave. -->
      <FieldTabella
        v-else-if="field.type === 'tabella'"
        :modelValue="effectiveValue"
        :tileSettings="tileSettings"
        @update:modelValue="onFieldUpdate($event)"
        @chiave="$emit('update:settingKey', $event)"
      />

      <FieldSpettacoli
        v-else-if="field.type === 'spettacoli'"
        :modelValue="effectiveValue"
        :tileSettings="tileSettings"
      />

      <FieldIconSelect
        v-else-if="field.type === 'icon-select'"
        :modelValue="effectiveValue"
        :options="field.options || []"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldMultiPills
        v-else-if="field.type === 'multi_pills'"
        :modelValue="effectiveValue"
        :options="field.optionsSource ? resolvedOptions : (field.options || [])"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldBoxShadow
        v-else-if="field.type === 'box-shadow'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldGradient
        v-else-if="field.type === 'gradient'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldFontFamily
        v-else-if="field.type === 'font-family'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldDatetime
        v-else-if="field.type === 'datetime'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldDate
        v-else-if="field.type === 'date'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldTime
        v-else-if="field.type === 'time'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldTextarea
        v-else-if="field.type === 'code'"
        :modelValue="effectiveValue"
        class="olo-field-code"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldTextShadow
        v-else-if="field.type === 'text-shadow'"
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
      />

      <BackgroundControls
        v-else-if="field.type === 'background'"
        :modelValue="effectiveValue || { type: 'none' }"
        :showParallax="field.showParallax !== false"
        @update:modelValue="onFieldUpdate($event)"
      />

      <!-- Typography popover (multi-key consolidated control) -->
      <FieldTypography
        v-else-if="field.type === 'typography'"
        :keys="field.keys || {}"
        :values="tileSettings || {}"
        :label="field.label || 'Tipografia'"
        :responsiveKeys="field.responsiveKeys || []"
        :letterSpacingUnit="field.letterSpacingUnit || 'px'"
        :presetKey="field.presetKey || ''"
        :linkedPresetKey="field.linkedPresetKey || ''"
        :linkedPresetGoverns="field.linkedPresetGoverns || []"
        :sizeMin="field.sizeMin"
        :sizeMax="field.sizeMax"
        :sizeStep="field.sizeStep"
        :maxWidthUnit="field.maxWidthUnit || 'ch'"
        :maxWidthMin="field.maxWidthMin"
        :maxWidthMax="field.maxWidthMax"
        :maxWidthStep="field.maxWidthStep"
        @update="$emit('update:settingKey', $event)"
      />

      <!-- Custom field types rendered by parent (content-items) -->
      <slot v-else-if="field.type === 'content-items'" name="content-items" />

      <!-- Text with AI alt generate button -->
      <div v-else-if="field.aiGenerate === 'alt'" class="mb-flex mb-gap-1 mb-items-end">
        <FieldText
          class="mb-flex-1"
          :modelValue="effectiveValue"
          @update:modelValue="onFieldUpdate($event)"
          @confirm="$emit('confirm', $event)"
        />
        <button
          class="mb-shrink-0 mb-px-2 mb-py-1.5 mb-bg-purple-600 hover:mb-bg-purple-500 mb-text-white mb-rounded mb-text-xs mb-transition-colors"
          :class="{ 'mb-opacity-50 mb-cursor-wait': aiAltLoading }"
          :disabled="aiAltLoading"
          :title="t('Genera alt text con AI')"
          @click="generateAiAlt"
        >
          <svg v-if="!aiAltLoading" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
          <span v-else class="mb-inline-block mb-animate-spin">⟳</span>
        </button>
      </div>

      <!-- Geocode field: text + search button (Nominatim) -->
      <div v-else-if="field.type === 'geocode'" class="mb-flex mb-flex-col mb-gap-1">
        <div class="mb-flex mb-gap-1 mb-items-end">
          <FieldText
            class="mb-flex-1"
            :modelValue="effectiveValue"
            @update:modelValue="onFieldUpdate($event)"
            @confirm="geocodeAddress"
            :placeholder="t('Via Roma 1, Milano...')"
          />
          <button
            class="mb-shrink-0 mb-px-2 mb-py-1.5 mb-bg-blue-600 hover:mb-bg-blue-500 mb-text-white mb-rounded mb-text-xs mb-transition-colors"
            :class="{ 'mb-opacity-50 mb-cursor-wait': geocodeLoading }"
            :disabled="geocodeLoading"
            :title="t('Cerca indirizzo')"
            @click="geocodeAddress"
          >
            <svg v-if="!geocodeLoading" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <span v-else class="mb-inline-block mb-animate-spin">⟳</span>
          </button>
        </div>
        <div v-if="geocodeError" class="mb-text-[10px] mb-text-red-400">{{ geocodeError }}</div>
        <div v-if="geocodeResult" class="mb-text-[10px] mb-text-green-400 mb-truncate" :title="geocodeResult">{{ geocodeResult }}</div>
      </div>

      <!-- number (caso non-inline: hoverable o layout='block'): NumberScrubber.
           Emette $event RAW come STRINGA (emitAs='string', '' se vuoto): stesso
           formato di prima — i renderer che distinguono '' (es. "Auto") e quelli
           che fanno parseInt restano identici. Slider inline solo se min/max noti. -->
      <NumberScrubber
        v-else-if="field.type === 'number'"
        :modelValue="effectiveValue"
        :min="field.min ?? null"
        :max="field.max ?? null"
        :step="field.step ?? 1"
        :defaultValue="fieldDefaultValue"
        :placeholder="field.responsive && respBp !== 'desktop' ? t('Eredita') : (field.placeholder || '')"
        emitAs="string"
        :sliderOnFocus="false"
        @update:modelValue="onFieldUpdate($event)"
      />

      <!-- unit: dimensione CSS con unità ('200px', '0.2em', '50%'). Salva la
           STESSA stringa CSS del vecchio campo testo ('' se vuoto = auto);
           valori non parsabili (calc, keyword) restano editabili raw. -->
      <FieldUnit
        v-else-if="field.type === 'unit'"
        :modelValue="effectiveValue"
        :units="field.units"
        :min="field.min"
        :max="field.max"
        :step="field.step"
        :placeholder="field.placeholder || ''"
        @update:modelValue="onFieldUpdate($event)"
      />

      <FieldText
        v-else
        :modelValue="effectiveValue"
        @update:modelValue="onFieldUpdate($event)"
        @confirm="$emit('confirm', $event)"
      />

      <!-- Stato Hover: il CONTROLLO sopra mostra e scrive già il valore hover (pilotato dal
           toggle Normale/Hover). Qui resta solo la durata della transizione + reset. NIENTE
           striscia arancione né controllo duplicato (era il "vecchio sistema").
           Senza durata (withHover noDuration: il renderer non ha una transizione da regolare)
           la riga resta solo per «Azzera», quando un valore hover c'è. -->
      <div
        v-if="field.hoverable && hoverOpen && (hoverDurationKey || hasHoverValue)"
        class="mb-mt-2 mb-flex mb-items-center mb-gap-2"
      >
        <template v-if="hoverDurationKey">
        <span class="mb-text-[10px] mb-font-semibold mb-text-gray-400 mb-uppercase mb-tracking-wide">{{ t('Durata') }}</span>
        <div class="mb-inline-flex mb-items-center mb-bg-white mb-border mb-border-gray-300 mb-rounded-md mb-overflow-hidden">
          <input
            type="number"
            min="0"
            max="3000"
            step="50"
            :value="hoverDurationValue"
            @input="onHoverDurationUpdate(Number($event.target.value))"
            class="mb-w-14 mb-bg-transparent mb-px-2 mb-py-1 mb-text-xs mb-text-gray-900 mb-text-center mb-outline-none"
          />
          <span class="mb-px-2 mb-py-1 mb-text-[10px] mb-text-gray-400 mb-bg-gray-50 mb-border-l mb-border-gray-200">ms</span>
        </div>
        </template>
        <button
          v-if="hasHoverValue"
          @click="resetHoverValue"
          class="mb-ml-auto mb-text-[11px] mb-text-gray-400 hover:mb-text-red-500 mb-px-1.5 mb-py-1 mb-transition-colors"
          :title="t('Reset valore hover')"
        >{{ t('Azzera') }}</button>
      </div>

      </template>
      </template>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, watch, inject, onMounted, onBeforeUnmount } from 'vue';
import InfoTip from './InfoTip.vue';
import { useBuilderStore } from '@/stores/builder';
import FieldText from './fields/FieldText.vue';
import FieldTextarea from './fields/FieldTextarea.vue';
import FieldSelect from './fields/FieldSelect.vue';
import FieldToggle from './fields/FieldToggle.vue';
import FieldColor from './fields/FieldColor.vue';
import FieldRange from './fields/FieldRange.vue';
import NumberScrubber from './fields/NumberScrubber.vue';
import FieldBox from './fields/FieldBox.vue';
import FieldBorder from './fields/FieldBorder.vue';
import FieldObjectPosition from './fields/FieldObjectPosition.vue';
import FieldImage from './fields/FieldImage.vue';
import FieldMedia from './fields/FieldMedia.vue';
import FieldLink from './fields/FieldLink.vue';
import FieldLottiePicker from './fields/FieldLottiePicker.vue';
import FieldGallery from './fields/FieldGallery.vue';
import DynamicQueryPanel from './DynamicQueryPanel.vue';
import FieldIcon from './fields/FieldIcon.vue';
import FieldMegaPanelMap from './fields/FieldMegaPanelMap.vue';
import FieldMappaStati from './fields/FieldMappaStati.vue';
import FieldTabella from './fields/FieldTabella.vue';
import FieldSpettacoli from './fields/FieldSpettacoli.vue';
import FieldMultiPills from './fields/FieldMultiPills.vue';
import FieldBoxShadow from './fields/FieldBoxShadow.vue';
import FieldGradient from './fields/FieldGradient.vue';
import FieldFontFamily from './fields/FieldFontFamily.vue';
import FieldUnit from './fields/FieldUnit.vue';
import FieldTypography from './fields/FieldTypography.vue';
import FieldDatetime from './fields/FieldDatetime.vue';
import FieldDate from './fields/FieldDate.vue';
import FieldTime from './fields/FieldTime.vue';
import FieldIconSelect from './fields/FieldIconSelect.vue';
import DynamicFieldToggle from './DynamicFieldToggle.vue';
import { useTilesStore } from '@/stores/tiles';
import { useStylesStore } from '@/stores/styles';
import { getElementDefaults } from '@/config/elementRegistry';
import { seedFromLegacy, legacyMirror, seedBorderFromColor } from '@/config/fieldLegacyBridge';
import { borderIsSet } from '@/composables/useBoxModel';
import { staccaUnita } from '@/utils/fieldLabel';
import { t } from '@/i18n';

import FieldEditor from './fields/FieldEditor.vue';
import FieldTextShadow from './fields/FieldTextShadow.vue';
import BackgroundControls from './BackgroundControls.vue';
import { useGlobalPanels } from '@/composables/useGlobalPanels';

const { openTypography } = useGlobalPanels();

// Anche i link (17 nov 2026, richiesta dell'utente): un pulsante col testo dinamico deve poter avere il link
// dinamico. Il renderer collegava già qualunque campo; mancava il comando ⚡ accanto all'URL.
const DYNAMIC_TYPES = ['text', 'textarea', 'editor', 'image', 'media', 'link'];

const props = defineProps({
  field: { type: Object, required: true },
  modelValue: { default: '' },
  tileId: { type: String, default: '' },
  dynamic: { type: Object, default: () => ({}) },
  tileSettings: { type: Object, default: null },
  // hover storage layout:
  //   false (default) → flat in tileSettings: settings[`${key}_hover`]
  //   true            → nested under .hover: tileSettings.hover[key]   (layout di tile.style.hover)
  hoverNested: { type: Boolean, default: false },
  // Tipo della tile i cui SETTINGS il campo legge (tab Stile, blocco Elemento): da qui
  // arriva il valore predefinito del doppio clic. Vuoto = si ricava da tileId, se c'è;
  // nessuna fonte per il Contenitore (tile.style) e per le voci dei ripetitori.
  tileType: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'update:dynamic', 'update:attachmentId', 'confirm', 'update:responsiveValue', 'update:hoverValue', 'update:settingKey']);

// Campo `type:'description'` dentro una sezione: la sua spiegazione va nella (i) accanto al
// titolo della sezione (CollapseSection la raccoglie), non in linea. Fuori da una sezione
// sezioneInfo è null e il campo disegna una riga con la sua (i).
const sezioneInfo = props.field.type === 'description' ? inject('oloSezioneInfo', null) : null;
const testoDescrizione = computed(() => t(props.field.description || props.field.label || ''));
let togliInfo = null;
onMounted(() => { if (sezioneInfo) togliInfo = sezioneInfo.registra(() => testoDescrizione.value); });
onBeforeUnmount(() => { if (togliInfo) togliInfo(); });

// ── Responsive per-field breakpoint ──
const respBreakpoints = [
  { key: 'desktop', label: 'Desktop', short: 'DT' },
  { key: 'tablet_landscape', label: 'Tablet L', short: 'TL' },
  { key: 'tablet', label: 'Tablet', short: 'TP' },
  { key: 'mobile_landscape', label: 'Mobile L', short: 'ML' },
  { key: 'mobile', label: 'Mobile', short: 'MB' },
];
const builderStore = useBuilderStore();
const respBp = ref('desktop');

// Disclosure per field.reveal (es. object-position pesante): parte chiuso, ma si apre
// già se il campo ha un valore personalizzato (≠ default) per non nascondere il lavoro fatto.
const revealOpen = ref(
  !!props.field.reveal &&
  props.modelValue != null && props.modelValue !== '' && props.modelValue !== 'center center'
);

// Sincronizza il breakpoint del campo con il viewMode della toolbar
watch(() => builderStore.viewMode, (mode) => {
  if (mode === 'desktop' || mode === 'widescreen') {
    respBp.value = 'desktop';
  } else {
    respBp.value = mode;
  }
}, { immediate: true });

const respKey = computed(() => {
  if (!props.field.responsive || respBp.value === 'desktop') return props.field.key;
  return props.field.key + '_' + respBp.value;
});

// Chiave storica di un valore per dispositivo (`legacyDeviceKeys: { tablet: 'responsive_height_tablet' }`):
// prima del selettore del dispositivo alcune tile salvavano la misura per tablet o telefono in un campo a
// parte. Finché la chiave nuova è vuota il campo mostra quella (il renderer fa lo stesso), e scrivendo
// nella chiave nuova la storica si svuota: resta un solo valore, senza migrare i dati.
const respLegacyKey = computed(() => {
  if (!props.field.responsive || respBp.value === 'desktop') return '';
  return (props.field.legacyDeviceKeys || {})[respBp.value] || '';
});

const respValue = computed(() => {
  if (!props.field.responsive || respBp.value === 'desktop') return props.modelValue;
  const s = props.tileSettings || {};
  if (respLegacyKey.value) {
    const nuovo = s[respKey.value];
    if (nuovo !== undefined && nuovo !== null && nuovo !== '') return nuovo;
    const storico = s[respLegacyKey.value];
    return storico !== undefined && storico !== null ? storico : '';
  }
  if (respKey.value in s) {
    return s[respKey.value];
  }
  return '';
});

// Layout INLINE compatto (label a sx, controllo a dx) per i numerici a dominio noto.
// Opt-out con field.layout==='block'; escluso per hoverable (la UI hover ha bisogno
// della riga intera). Opt-in generico futuro con field.layout==='inline'.
// Layout "controllo a destra del titolo" (densità).
//  • compatti  → controllo piccolo allineato a destra (toggle/numero/range)
//  • fill      → il controllo riempie la parte destra (select/colore/testo/link/…)
// Restano IMPILATI a tutta larghezza: textarea, editor, media, immagine, galleria e
// tutti i compositi (background, gradient, transform, shadow, border, spacing, …),
// che hanno bisogno di tutta la riga.
const INLINE_COMPACT = ['range', 'number', 'toggle', 'unit'];
const INLINE_FILL = ['select', 'color', 'text', 'link', 'font-family', 'date', 'time', 'datetime'];
const inlineFill = computed(() => INLINE_FILL.includes(props.field.type));
const renderInline = computed(() => {
  const f = props.field;
  if (f.layout === 'block') return false;
  if (f.hoverable) return false;
  if (f.aiGenerate === 'alt') return false; // testo + bottone AI accanto → resta block
  if (f.type === 'geocode') return false;    // testo + bottone ricerca → resta block
  return INLINE_COMPACT.includes(f.type) || INLINE_FILL.includes(f.type);
});

function onFieldUpdate(value) {
  // Stato Hover (toggle Normale/Hover su campo hoverable): scrivi sul valore hover,
  // così il CONTROLLO principale modifica direttamente l'hover (niente più sub-control).
  if (props.field.hoverable && hoverOpen.value) {
    emit('update:hoverValue', { key: hoverKey.value, value });
    return;
  }
  if (props.field.responsive && respBp.value !== 'desktop') {
    emit('update:responsiveValue', { key: respKey.value, value });
    if (respLegacyKey.value) emit('update:settingKey', { key: respLegacyKey.value, value: '' });
  } else {
    emit('update:modelValue', value);
  }
  // Ponte legacy: ricopia la sintesi del valore composito sulle vecchie chiavi
  // piatte, così il renderer non ancora migrato continua a rendere corretto.
  for (const m of legacyMirror(props.field, value)) {
    emit('update:settingKey', m);
  }
  // Chiavi sorelle tenute allineate (`scriviAnche: v => ({ chiave: valore })`), per i renderer
  // e le condizioni che leggono ancora la chiave storica.
  if (typeof props.field.scriviAnche === 'function') {
    for (const [key, val] of Object.entries(props.field.scriviAnche(value) || {})) {
      emit('update:settingKey', { key, value: val });
    }
  }
}

// ── Hover state (inline per-field) ──
// Local override (user clicked the eye icon on this specific field).
const _localHoverOpen = ref(false);
// Global toggle (Inspector V2 amber "Hover" pill): when ON, every hoverable
// field opens its hover variant by default. The local toggle still wins when
// the user clicks the eye on a specific field — _localHoverOpen tracks that.
const hoverOpen = computed({
  get() {
    if (!props.field.hoverable) return false;
    return _localHoverOpen.value || builderStore.editingHover;
  },
  set(v) { _localHoverOpen.value = v; },
});

const hoverKey = computed(() => {
  if (!props.field.hoverable) return '';
  // For nested layout (style.hover.X) the "hoverKey" è il NAME usato dentro tileSettings.hover[],
  // di default uguale a field.key (NO suffisso _hover, perché siamo già nel namespace .hover).
  if (props.hoverNested) return props.field.hoverKey || props.field.key;
  return props.field.hoverKey || `${props.field.key}_hover`;
});

const hoverDurationKey = computed(() => {
  if (!props.field.hoverable || props.field.hoverNoDuration) return '';
  if (props.hoverNested) return props.field.hoverDurationKey || `${props.field.key}_hover_duration`;
  return props.field.hoverDurationKey || `${props.field.key}_hover_duration`;
});

const hoverValue = computed(() => {
  if (!hoverKey.value || !props.tileSettings) return '';
  if (props.hoverNested) {
    const nested = props.tileSettings.hover || {};
    return hoverKey.value in nested ? nested[hoverKey.value] : '';
  }
  return hoverKey.value in props.tileSettings ? props.tileSettings[hoverKey.value] : '';
});

const hasHoverValue = computed(() => {
  const v = hoverValue.value;
  if (v == null || v === '') return false;
  // Bordo: `linked: true` e lo stile non dicono che l'hover sia impostato (lati o colore sì).
  if (props.field.type === 'border') return borderIsSet(v);
  // For object-typed fields (border, border-radius, spacing) treat as set when any non-zero/non-empty member exists
  if (typeof v === 'object') {
    try {
      return Object.values(v).some(x => x !== 0 && x !== '' && x !== false && x != null);
    } catch (_) { return false; }
  }
  return true;
});

const hoverDurationValue = computed(() => {
  if (!hoverDurationKey.value || !props.tileSettings) return props.field.hoverDefaultDuration ?? 300;
  const v = props.tileSettings[hoverDurationKey.value];
  return (v == null || v === '') ? (props.field.hoverDefaultDuration ?? 300) : v;
});

function onHoverDurationUpdate(value) {
  if (!hoverDurationKey.value) return;
  emit('update:hoverValue', { key: hoverDurationKey.value, value });
}

function resetHoverValue() {
  if (!hoverKey.value) return;
  // Reset to empty/null per field type
  const f = props.field;
  let empty = '';
  // Raggio: «Azzera» = nessun hover. Un oggetto a zeri per il PHP è «angoli vivi in
  // hover» (Olobuild_Tile_Utils::has_radius_hover) e squadrava l'elemento al passaggio.
  if (f.type === 'border-radius') empty = '';
  else if (f.type === 'spacing') empty = { top: 0, right: 0, bottom: 0, left: 0, linked: true };
  else if (f.type === 'border') empty = { top: 0, right: 0, bottom: 0, left: 0, linked: true, style: '', color: '' };
  else if (f.type === 'toggle') empty = false;
  emit('update:hoverValue', { key: hoverKey.value, value: empty });
}

const resolvedOptions = computed(() => {
  if (props.field.optionsSource) {
    const md = window.oloData || {};
    if (props.field.optionsSource === 'wpMenus') {
      return (md.wpMenus || []).map(m => ({ value: m.id, label: m.name }));
    }
    if (props.field.optionsSource === 'postTypes') {
      return (md.postTypes || []);
    }
    if (props.field.optionsSource === 'tipiContenuto') {
      // Articoli, Pagine e ogni tipo pubblico del sito; «Custom Post Type» (lo slug scritto a mano) solo per chi l'ha già.
      const tipi = [...(md.postTypes || [])];
      tipi.splice(tipi.length ? 1 : 0, 0, { value: 'page', label: t('Pagine') });
      if (props.modelValue === 'custom') tipi.push({ value: 'custom', label: t('Custom Post Type') });
      return tipi;
    }
    if (props.field.optionsSource === 'tipiArgomenti') {
      // «Indice argomenti»: i tipi con argomenti e sottoargomenti (e le Pagine); vuoto = quello del contenuto aperto.
      return [{ value: '', label: t('Quello del contenuto aperto') }, ...(md.tipiArgomenti || [])];
    }
    if (props.field.optionsSource === 'campiNewsletter') {
      // I campi in più della tile Newsletter: quelli che OLOnews chiede all'iscritto (Iscritti › Campi)
      return md.campiNewsletter || [];
    }
    if (props.field.optionsSource === 'campiAllegati') {
      // I campi Allegati dei tipi di contenuto (Impostazioni › Tipi di contenuto); il primo è «Elenco qui sotto».
      return md.campiAllegati?.length ? md.campiAllegati : [{ value: '', label: t('Elenco qui sotto') }];
    }
    if (props.field.optionsSource === 'vociDi') {
      // Le voci di un ripetitore della stessa tile (`voci: { lista, valore, etichetta }`): per scegliere un campo del
      // modulo («Campo email» delle integrazioni del Form) invece di scriverne a mano il nome tecnico.
      const tilesStore = useTilesStore();
      const tile = props.tileId ? tilesStore.getTileById(props.tileId) : null;
      const v = props.field.voci || {};
      const lista = (tile?.settings || props.tileSettings || {})[v.lista || 'fields'];
      const valore = v.valore || 'name';
      const etichetta = v.etichetta || 'label';
      const filtro = v.filtro || null;   // { chiave, valori: [...] }: solo le voci di quei tipi
      const voci = (Array.isArray(lista) ? lista : []).filter((it) => it && String(it[valore] || '').trim()
        && (!filtro || (filtro.valori || []).includes(it[filtro.chiave])));
      const opzioni = voci.map((it) => ({ value: String(it[valore]), label: String(it[etichetta] || it[valore]) + ' (' + it[valore] + ')' }));
      const attuale = props.modelValue;
      if (attuale && !opzioni.some((o) => o.value === String(attuale))) opzioni.unshift({ value: String(attuale), label: String(attuale) });
      return [{ value: '', label: props.field.nessuna || t('— Scegli un campo —') }, ...opzioni];
    }
    if (props.field.optionsSource === 'termini') {
      // I termini della tassonomia scelta in un altro campo della tile (optionsDependOn), sottocategorie rientrate.
      const tilesStore = useTilesStore();
      const tile = props.tileId ? tilesStore.getTileById(props.tileId) : null;
      const tax = tile?.settings?.[props.field.optionsDependOn || 'taxonomy'] || '';
      return tax ? ((md.termini || {})[tax] || []) : [];
    }
    if (props.field.optionsSource === 'taxonomies') {
      return (md.taxonomies || []);
    }
    if (props.field.optionsSource === 'templates') {
      return (md.templateList || []);
    }
    if (props.field.optionsSource === 'widgetTemplates') {
      return (md.widgetTemplates || [{ value: 0, label: t('— Nessun widget —') }]);
    }
    if (props.field.optionsSource === 'metaPrefixes') {
      return md.metaPrefixes || [];
    }
    if (props.field.optionsSource === 'serviceList') {
      const list = (md.serviceList || []);
      return [{ value: '', label: t('— Tutti i servizi —') }, ...list];
    }
    if (props.field.optionsSource === 'wpPages') {
      return md.wpPages || [];
    }
    if (props.field.optionsSource === 'searchTiles') {
      const tilesStore = useTilesStore();
      const results = [{ value: '', label: t('— Nessuna ricerca —') }];
      const walk = (nodes) => {
        for (const node of nodes) {
          if (node.type === 'livesearch' || node.type === 'search') {
            const lbl = node.settings?.placeholder || (node.type === 'livesearch' ? t('Ricerca Live') : t('Ricerca'));
            results.push({ value: node.id, label: (node.type === 'livesearch' ? t('Ricerca Live') : t('Ricerca')) + ' — ' + lbl });
          }
          if (Array.isArray(node.children)) walk(node.children);
        }
      };
      walk(tilesStore.canvasTiles || []);
      return results;
    }
    if (props.field.optionsSource === 'langTiles') {
      // Tile langswitcher del template, referenziabili dal megamenu (lang_tile_id).
      const tilesStore = useTilesStore();
      // 1.4.1271: «Selettore lingua», numerati solo se sono più d'uno (prima «Selettore lingua — d5b7ccac»)
      const trovati = [];
      const walk = (nodes) => {
        for (const node of nodes) {
          if (node.type === 'langswitcher') trovati.push(node.id);
          if (Array.isArray(node.children)) walk(node.children);
        }
      };
      walk(tilesStore.canvasTiles || []);
      return [{ value: '', label: t('Nessuno') }].concat(trovati.map((id, k) => ({
        value: id, label: t('Selettore lingua') + (trovati.length > 1 ? ' ' + (k + 1) : ''),
      })));
    }
    if (props.field.optionsSource === 'metaKeys') {
      // Lista meta_key disponibili per il post_type corrente, dipendente da optionsDependOn (default: 'post_type')
      const depKey = props.field.optionsDependOn || 'post_type';
      const tilesStore = useTilesStore();
      const tile = props.tileId ? tilesStore.getTileById(props.tileId) : null;
      const postType = tile?.settings?.[depKey] || 'post';
      const map = (md.metaKeys || {})[postType] || [];
      const opts = [{ value: '', label: t('— Nessun filtro —') }];
      map.forEach(m => opts.push({ value: m.key, label: m.label }));
      return opts;
    }
    if (props.field.optionsSource === 'metaValues') {
      // Valori distinti per il meta_key selezionato. optionsDependOn può essere
      // stringa (campo meta_key) o array [post_type_field, meta_key_field].
      const dep = props.field.optionsDependOn || ['post_type', 'meta_filter_key'];
      const [ptKey, mkKey] = Array.isArray(dep) ? dep : ['post_type', dep];
      const tilesStore = useTilesStore();
      const tile = props.tileId ? tilesStore.getTileById(props.tileId) : null;
      const postType = tile?.settings?.[ptKey] || 'post';
      const metaKey = tile?.settings?.[mkKey] || '';
      if (!metaKey) return [{ value: '', label: t('— Seleziona prima la chiave —') }];
      const map = (md.metaKeys || {})[postType] || [];
      const entry = map.find(m => m.key === metaKey);
      if (!entry || !entry.values?.length) return [{ value: '', label: t('— Nessun valore disponibile —') }];
      const opts = [{ value: '', label: t('— Tutti i valori —') }];
      entry.values.forEach(v => opts.push({ value: v, label: v }));
      return opts;
    }
    if (props.field.optionsSource === 'globalTypography') {
      const stylesStore = useStylesStore();
      const sets = stylesStore.globalTypography || [];
      return [
        { value: '', label: t('— Nessuno —') },
        ...sets.map(gt => ({ value: gt.id, label: gt.label || gt.id }))
      ];
    }
    if (props.field.optionsSource === 'wpMenuItems') {
      const depKey = props.field.optionsDependOn || 'menu_id';
      const tilesStore = useTilesStore();
      const tile = props.tileId ? tilesStore.getTileById(props.tileId) : null;
      const menuId = parseInt(tile?.settings?.[depKey] || 0);
      const menu = (md.wpMenus || []).find(m => m.id === menuId);
      if (!menu || !menu.items) return [{ value: '0', label: t('— Seleziona —') }];
      const opts = [{ value: '0', label: t('— Seleziona —') }];
      menu.items.forEach(item => {
        const indent = item.parent ? '— ' : '';
        opts.push({ value: String(item.id), label: indent + item.title });
      });
      return opts;
    }
  }
  return props.field.options || [];
});

const allowDynamic = computed(() => {
  if (props.field.allowDynamic === false) return false;
  if (props.field.allowDynamic === true) return true;
  return DYNAMIC_TYPES.includes(props.field.type);
});

// Determine component and props for the slot content
const fieldComponent = computed(() => {
  switch (props.field.type) {
    case 'toggle': return FieldToggle;
    case 'color': return FieldColor;
    case 'select': return FieldSelect;
    case 'range': return FieldRange;
    case 'border-radius': return FieldBox;
    case 'spacing': return FieldBox;
    case 'border': return FieldBorder;
    case 'object-position': return FieldObjectPosition;
    case 'editor': return FieldEditor;
    case 'image': return FieldImage;
    case 'link': return FieldLink;
    case 'media': return FieldMedia;
    case 'gallery': return FieldGallery;
    case 'icon': return FieldIcon;
    case 'textarea': return FieldTextarea;
    case 'megapanel-map': return FieldMegaPanelMap;
    case 'mappa-stati': return FieldMappaStati;
    case 'tabella': return FieldTabella;
    case 'spettacoli': return FieldSpettacoli;
    case 'icon-select': return FieldIconSelect;
    case 'multi_pills': return FieldMultiPills;
    case 'box-shadow': return FieldBoxShadow;
    case 'gradient': return FieldGradient;
    case 'datetime': return FieldDatetime;
    case 'date': return FieldDate;
    case 'time': return FieldTime;
    case 'code': return FieldTextarea;
    case 'text-shadow': return FieldTextShadow;
    case 'background': return BackgroundControls;
    default: return FieldText;
  }
});

const effectiveValue = computed(() => {
  // Stato Hover attivo: il controllo principale mostra il valore hover (toggle Normale/Hover).
  if (props.field.hoverable && hoverOpen.value) {
    const h = hoverValue.value;
    if (props.field.type === 'border') {
      const base = normalValue();
      const lati = base && typeof base === 'object' ? base : null;
      // Hover nel formato storico (sola stringa colore, es. submit_hover_border_color):
      // i lati e lo stile sono quelli del bordo normale, cambia solo il colore.
      if (typeof h === 'string' && h !== '') return { ...(lati || seedBorderFromColor(h, props.field.legacyWidth ?? 1)), color: h };
      // Hover non ancora impostato: si parte dal bordo normale. Da un bordo a zero,
      // scegliere il solo colore salvava lati a 0 e in hover il bordo spariva.
      if (!borderIsSet(h) && lati) return { ...lati, color: '' };
    }
    return h;
  }
  const v = normalValue();
  // Un interruttore senza valore salvato mostra il default della tile (quello che legge il renderer): prima la
  // stringa vuota diventava «acceso» (18 nov 2026, «Attiva scroll fisso» acceso in ogni colonna nuova).
  if (props.field.type === 'toggle' && (v === undefined || v === null || v === '')) {
    const d = fieldDefaultValue.value;
    return d === undefined || d === null || d === '' ? false : d;
  }
  // Un menu senza valore salvato mostra il suo `default` (quello che il renderer usa davvero) invece di «—»:
  // «Fusione» del Contenitore, per esempio, era vuoto su ogni tile pur essendo «Normale» (16 nov 2026).
  if (props.field.type === 'select' && (v === undefined || v === null || v === '') && props.field.default !== undefined
      && (props.field.options || []).some((o) => o && String(o.value) === String(props.field.default))) {
    return props.field.default;
  }
  return v;
});

// Valore dello stato Normale, con i ponti verso i formati storici.
function normalValue() {
  const v = props.field.responsive ? respValue.value : props.modelValue;
  // Ponte legacy: un controllo composito (spacing/border-radius/border) montato su
  // una tile che salva ancora le chiavi piatte parte VUOTO. Invece di mostrare uno
  // zero bugiardo, si inizializza dai valori legacy davvero in uso.
  if (props.field.legacyKeys && (v === undefined || v === null || v === '')) {
    const seed = seedFromLegacy(props.field, props.tileSettings);
    if (seed !== undefined) return seed;
  }
  // Bordo nel formato storico: la chiave conteneva la sola stringa colore.
  if (props.field.type === 'border' && typeof v === 'string' && v !== '') {
    const seed = seedBorderFromColor(v, props.field.legacyWidth ?? 1);
    if (seed !== undefined) return seed;
  }
  // Valori salvati che il controllo non offre più: si MOSTRANO come il loro equivalente
  // (`valoriStorici: { vecchio: mostrato }`, stessa resa nel PHP). Il valore salvato non
  // cambia finché non lo si modifica: senza, una select non evidenziava nessuna opzione e
  // un range mostrava un numero che il sito non rende.
  const storici = props.field.valoriStorici;
  if (storici && v != null && typeof v !== 'object' && Object.prototype.hasOwnProperty.call(storici, String(v))) {
    return storici[String(v)];
  }
  // Una scelta che storicamente stava in un'ALTRA chiave (`valoreDa: (v, settings) => mostrato`):
  // due select fusi in uno mostrano quella che il renderer usa davvero. Va con `scriviAnche`.
  if (typeof props.field.valoreDa === 'function') {
    return props.field.valoreDa(v, props.tileSettings || {});
  }
  return v;
}
// `hoverOpen`/`hoverKey`/`hoverValue` sono definiti più sotto (const): vengono usati qui solo
// a runtime (computed lazy / handler), mai durante l'inizializzazione → nessun TDZ.

// Auto-detect media type for FieldMedia from explicit field.accept or by parsing field.key.
// e.g. 'bg_video' / 'hover_video' / 'video_url' → 'video';  'pdf_url' → 'application/pdf'
const mediaAccept = computed(() => {
  if (props.field.accept) return props.field.accept;
  const k = String(props.field.key || '').toLowerCase();
  if (/(^|_)(video)(_|$)|video_url|hover_video|bg_video|front_video|back_video/.test(k)) return 'video';
  if (/(^|_)(audio|sound|music)(_|$)|audio_url/.test(k)) return 'audio';
  if (/(^|_)(pdf)(_|$)|pdf_url/.test(k)) return 'application/pdf';
  if (/(^|_)(image|img|photo|poster|bg_image|hover_image|cover)(_|$)/.test(k)) return 'image';
  return 'all';
});

// Contesto per il field 'object-position' (FieldObjectPosition): immagine + frame del
// FRATELLO nello stesso settings, così il pad disegna il ritaglio reale e calcola l'asse
// bloccato. Chiavi standard del tile Immagine, sovrascrivibili via field.contextKeys.
// Senza tileSettings/immagine il controllo resta usabile (pad neutro).
// contextKeys: ogni voce può essere il NOME di una chiave di settings (risolta su
// tileSettings) OPPURE un valore LETTERALE costante (utile dove l'aspetto/fit è fisso
// e non esiste una chiave, es. una cover sempre 1:1 → ratio:'1/1', fit:'cover'/'(cover)').
const OP_FITS = ['cover', 'contain', 'fill', 'none', 'scale-down'];
function literalFit(k) {
  if (!k) return null;
  const c = String(k).replace(/[()]/g, '').trim();
  return OP_FITS.includes(c) ? c : null;
}
function literalRatio(k) {
  if (!k) return null;
  if (k === 'auto') return 'auto';
  if (/^\d+(?:\.\d+)?\s*[/:]\s*\d+(?:\.\d+)?$/.test(k)) return k; // '16/9', '4:3'
  if (/^\d+(?:\.\d+)?$/.test(k)) return k;                        // '1.5'
  return null;
}
/*
 * Contesto per il campo galleria quando accende l'inquadratura per singola foto.
 * Serve a due cose sole: disegnare il pad col ritaglio VERO (fit) e sapere da
 * quale posizione parte una foto che non ne ha ancora una sua (pos).
 */
const contestoGalleria = computed(() => {
  const s = props.tileSettings || {};
  const ck = props.field.contextKeys || {};
  return {
    fit: (ck.fit && s[ck.fit]) || literalFit(ck.fit) || 'cover',
    pos: (ck.pos && s[ck.pos]) || 'center center',
  };
});

const objectPositionContext = computed(() => {
  const s = props.tileSettings || {};
  const ck = props.field.contextKeys;
  // Senza contextKeys → fallback alle chiavi del tile Immagine.
  const srcKey   = ck ? ck.src         : 'image_url';
  const fitKey   = ck ? ck.fit         : 'object_fit';
  const ratioKey = ck ? ck.ratio       : 'aspect_ratio';
  const rcKey    = ck ? ck.ratioCustom : 'aspect_ratio_custom';

  // fit: chiave settings, altrimenti valore letterale, altrimenti 'cover'.
  let objectFit = 'cover';
  if (fitKey && s[fitKey]) objectFit = s[fitKey];
  else { const lf = literalFit(fitKey); if (lf) objectFit = lf; }

  // ratio: chiave settings, altrimenti valore letterale ('16/9','1/1','auto').
  let ar;
  if (ratioKey && (ratioKey in s)) ar = s[ratioKey];
  else ar = literalRatio(ratioKey);
  const frameRatio = ar === 'custom'
    ? (rcKey && s[rcKey] ? s[rcKey] : 'auto')
    : (ar || 'auto');

  return {
    imageSrc: (srcKey && s[srcKey]) ? s[srcKey] : (ck ? '' : (s.hover_image || '')),
    objectFit,
    frameRatio,
  };
});

// Doppio clic = valore predefinito (FieldRange/NumberScrubber). Fonte unica, in ordine:
// field.default → config JS della tile (getElementDefaults, gli stessi che normalizeNodes
// fonde nei settings) → default PHP registrati (registeredTiles). La tile è tileType (tab
// Stile) o quella di tileId (Contenuto). In Hover e su un dispositivo ≠ desktop il controllo
// scrive un'ALTRA chiave: vale il default di QUELLA chiave e, se manca, '' (= nessuna
// variazione in hover / «Eredita»), mai il default della chiave normale: 100 in
// hover_filter_brightness sostituirebbe in hover tutta la catena dei filtri. Il Contenitore
// (hoverNested, tile.style) non ha default nei settings della tile. Senza nessuna fonte →
// null: NumberScrubber ripiega sul minimo come prima.
const hasOwn = (o, k) => !!o && typeof o === 'object' && Object.prototype.hasOwnProperty.call(o, k);
const fieldDefaultValue = computed(() => {
  const f = props.field;
  const inHover = !!f.hoverable && hoverOpen.value;
  const inBp = !inHover && !!f.responsive && respBp.value !== 'desktop';
  if (!inHover && !inBp && hasOwn(f, 'default')) return f.default;
  const nessuno = (inHover || inBp) ? '' : null;
  if (props.hoverNested) return nessuno;
  const tilesStore = useTilesStore();
  const type = props.tileType || (props.tileId ? tilesStore.getTileById?.(props.tileId)?.type : '') || '';
  if (!type) return nessuno;
  const key = inHover ? hoverKey.value : (inBp ? respKey.value : f.key);
  const js = getElementDefaults(type);
  if (hasOwn(js, key)) return js[key];
  const reg = tilesStore.registeredTiles?.find?.(t => t.type === type)?.defaults;
  if (hasOwn(reg, key)) return reg[key];
  return nessuno;
});

// Valore "personalizzato" (≠ default) — usato dal pallino sul pulsante reveal.
const hasNonDefaultValue = computed(() => {
  const v = effectiveValue.value;
  if (v == null || v === '') return false;
  const def = fieldDefaultValue.value;
  return def == null ? (v !== 'center center') : JSON.stringify(v) !== JSON.stringify(def);
});

// L'etichetta, già tradotta, meno l'unità di misura: quella va mostrata DENTRO
// il controllo (la valbox di NumberScrubber), non scritta a mano nel nome del
// campo. Vale solo per i controlli che sanno mostrarla — vedi utils/fieldLabel.
const etichetta = computed(() => staccaUnita(t(props.field.label), props.field.type));
const unitaCampo = computed(() => props.field.unit || etichetta.value.unita || '');

// Chiave ed etichetta del campo per le icone delle scelte brevi (FieldSelect → iconeOpzioni).
const campoSelect = computed(() => `${props.field.key || ''} ${props.field.label || ''}`);

const fieldProps = computed(() => {
  const base = { modelValue: effectiveValue.value };
  switch (props.field.type) {
    case 'select': return { ...base, options: resolvedOptions.value, ui: props.field.ui || 'auto', campo: campoSelect.value };
    case 'range': return { ...base, min: props.field.min || 0, max: props.field.max || 100, step: props.field.step || 1, defaultValue: fieldDefaultValue.value, unit: unitaCampo.value };
    case 'spacing': return { ...base, mode: 'sides', preview: 'none', sliderMax: Number(props.field.max ?? 200), units: unitaCampo.value ? [unitaCampo.value] : ['px'], defaultUnit: unitaCampo.value || 'px' };
    case 'border-radius': return { ...base, mode: 'corners', units: unitaCampo.value ? [unitaCampo.value] : ['px'], defaultUnit: unitaCampo.value || 'px' };
    case 'object-position': return { ...base, imageSrc: objectPositionContext.value.imageSrc, frameRatio: objectPositionContext.value.frameRatio, objectFit: objectPositionContext.value.objectFit };
    case 'media': return { ...base, accept: mediaAccept.value };
    case 'editor': return { ...base, mode: props.field.mode || 'inline', strumenti: props.field.strumenti || null, aCapo: !!props.field.aCapo };
    case 'icon-select': return { ...base, options: props.field.options || [] };
    case 'multi_pills': return { ...base, options: props.field.optionsSource ? resolvedOptions.value : (props.field.options || []) };
    case 'megapanel-map': return { ...base, vuoto: props.field.vuoto || '' };
    case 'mappa-stati': return { ...base, tileSettings: props.tileSettings };
    case 'tabella': return { ...base, tileSettings: props.tileSettings };
    case 'spettacoli': return { ...base, tileSettings: props.tileSettings };
    case 'code': return { ...base, class: 'olo-field-code' };
    // Anche nei campi collegabili ai contenuti dinamici (DynamicFieldToggle passa da qui): l'elenco salvato con «|» si
    // mostra una voce per riga (prima, col fulmine, le frasi del Nastro restavano tutte in una riga).
    case 'textarea': return { ...base, righeDa: props.field.righeDa || '' };
    default: return base;
  }
});

// ── AI Alt Text Generation ──
const tilesStore = useTilesStore();
const aiAltLoading = ref(false);
async function generateAiAlt() {
  const tile = tilesStore.tiles?.[props.tileId];
  const imageUrl = tile?.settings?.image_url || tile?.settings?.image || tile?.settings?.url || '';
  if (!imageUrl) return;
  aiAltLoading.value = true;
  try {
    const resp = await fetch((window.oloData?.restUrl || '/wp-json/') + 'olobuild/v1/ai/generate-alt', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': window.oloData?.nonce || '' },
      body: JSON.stringify({ image_url: imageUrl, language: 'it' }),
    });
    const data = await resp.json();
    if (data?.text) {
      emit('update:modelValue', data.text);
    }
  } catch (e) {
    console.error('AI alt generation failed:', e);
  } finally {
    aiAltLoading.value = false;
  }
}

// ── Geocode (Nominatim) ──
const geocodeLoading = ref(false);
const geocodeError = ref('');
const geocodeResult = ref('');

async function geocodeAddress() {
  const query = (props.field.type === 'geocode') ? (effectiveValue.value || '').trim() : '';
  if (!query) return;
  geocodeLoading.value = true;
  geocodeError.value = '';
  geocodeResult.value = '';
  try {
    const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(query);
    const resp = await fetch(url, { headers: { 'Accept-Language': 'it' } });
    const data = await resp.json();
    if (data && data.length > 0) {
      const place = data[0];
      const targetLat = props.field.targetLat || 'latitude';
      const targetLng = props.field.targetLng || 'longitude';
      const targetZoom = props.field.targetZoom || 'zoom';
      tilesStore.updateTile(props.tileId, {
        [targetLat]: parseFloat(place.lat).toFixed(6),
        [targetLng]: parseFloat(place.lon).toFixed(6),
        [targetZoom]: '16',
      });
      geocodeResult.value = place.display_name;
    } else {
      geocodeError.value = t('Nessun risultato trovato');
    }
  } catch (e) {
    geocodeError.value = t('Errore nella ricerca');
    console.error('Geocode failed:', e);
  } finally {
    geocodeLoading.value = false;
  }
}

function onDynamicUpdate(dynamicUpdate, isRemove) {
  if (isRemove) {
    emit('update:dynamic', dynamicUpdate, true);
  } else {
    emit('update:dynamic', dynamicUpdate);
  }
}
</script>

<style scoped>
/* Scorciatoia accanto al select degli stili tipografici globali */
.olo-new-style-btn {
  flex: none;
  display: inline-flex;
  align-items: center;
  gap: 3px;
  height: 30px;
  padding: 0 8px;
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  color: #6b7280;
  font-size: 11px;
  white-space: nowrap;
  cursor: pointer;
  transition: all 0.12s;
}
.olo-new-style-btn:hover {
  border-color: var(--olo-ui-accent, #e8622a);
  color: var(--olo-ui-accent, #e8622a);
}
.olo-new-style-btn:focus-visible {
  outline: 2px solid var(--olo-ui-accent, #e8622a);
  outline-offset: 1px;
}

/* Layout "controllo a destra del titolo".
   • .olo-field-inline      → compatto: label a sx, controllo piccolo a dx
   • .olo-field-inline-fill → il controllo riempie la parte destra (select/testo/…)
   In entrambi la label tronca con ellissi (tooltip = label intera). */
.olo-field-inline,
.olo-field-inline-fill {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 30px;
}
.olo-field-inline { justify-content: space-between; }
.olo-field-inline > .olo-fi-label { flex: 1 1 auto; min-width: 0; }
.olo-field-inline > .olo-fi-control { flex: 0 0 auto; }
.olo-field-inline-fill > .olo-fi-label { flex: 0 1 auto; min-width: 0; max-width: 46%; }
.olo-field-inline-fill > .olo-fi-control { flex: 1 1 0; min-width: 0; }
.olo-fi-label {
  display: flex;
  align-items: center;
  margin: 0;
  font-size: 12px;
  font-weight: 500;
  color: #9ca3af;
  cursor: default;
}
.olo-fi-text {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
/* Campo `unit` reso compatto a destra del titolo (pill numero + unità, come i range):
   il numero ha larghezza fissa così non collassa nella colonna auto. */
.olo-field-inline > .olo-fi-control :deep(.fu-num) {
  flex: 0 0 48px;
  width: 48px;
  text-align: center;
}
.olo-field-inline > .olo-fi-control :deep(.fu-raw) {
  flex: 0 0 110px;
  width: 110px;
}

:deep(.olo-field-code) textarea,
.olo-field-code :deep(textarea) {
  font-family: 'Fira Code', 'Consolas', 'Monaco', 'Courier New', monospace;
  font-size: 12px;
  tab-size: 2;
  white-space: pre;
  line-height: 1.5;
}

/* Toggle Normale / Hover — UNICA grafica condivisa con .olo-es-seg (StyleEffectsStack)
   e .olo-bs-seg (StyleBoxStack): navy + pill bianca attiva. Scritto a mano (non Tailwind
   arbitrario [#hex], che il JIT non compila in modo affidabile) → identico ovunque. */
.olo-hover-seg {
  --olo-ui-accent: #e8622a;
  display: inline-flex;
  background: #16263d;
  border-radius: 9px;
  padding: 3px;
  gap: 2px;
}
.olo-hover-seg button {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  border: none;
  background: transparent;
  color: rgba(255, 255, 255, 0.7);
  font-size: 12px;
  font-weight: 600;
  padding: 4px 12px;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s;
}
.olo-hover-seg button:hover { color: #fff; }
.olo-hover-seg button.on { background: #fff; color: #1f2937; box-shadow: 0 1px 2px rgba(16, 24, 40, 0.12); }
.olo-hover-seg button:focus-visible { outline: 2px solid var(--olo-ui-accent); outline-offset: 1px; }
.olo-hover-seg-dot { width: 5px; height: 5px; border-radius: 50%; background: var(--olo-ui-accent); }

/* Disclosure "Mostra/Nascondi punto focale" (field.reveal). Accento = arancio chrome. */
.olo-reveal-btn {
  --olo-ui-accent: #e8622a;
  display: flex; align-items: center; gap: 6px; width: 100%;
  padding: 7px 9px; border: 1px dashed #cdd2d9; border-radius: 8px;
  background: #fff; color: #374151; font-size: 12px; font-weight: 600;
  cursor: pointer; transition: border-color .15s, color .15s;
}
.olo-reveal-btn:hover { border-color: var(--olo-ui-accent); color: var(--olo-ui-accent); }
.olo-reveal-btn.is-open { border-style: solid; }
.olo-reveal-btn:focus-visible { outline: 2px solid var(--olo-ui-accent); outline-offset: 1px; }
.olo-reveal-chev { flex: none; transition: transform .15s; }
.olo-reveal-btn.is-open .olo-reveal-chev { transform: rotate(90deg); }
.olo-reveal-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--olo-ui-accent); margin-left: auto; }
.olo-reveal-body { margin-top: 8px; }

/* Spiegazioni: una (i) accanto all'etichetta che apre un popup (InfoTip), mai testo in linea. */
.olo-field-info { margin-left: 3px; color: #94a3b8; }
.olo-fi-label .olo-field-info { flex: none; }
.olo-field-info-row { display: flex; justify-content: flex-end; margin-bottom: -4px; }
.olo-reveal-riga { display: flex; align-items: center; gap: 6px; }
.olo-reveal-riga > .olo-reveal-btn { flex: 1 1 auto; min-width: 0; }
.olo-desc-row {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 11px;
  color: #64748b;
}
.olo-desc-row :deep(.olo-info-btn) { color: #64748b; }
/* Galleria dagli articoli: lo stesso avviso delle voci dei ripetitori (ContentItemsEditor) */
/* Slide dagli articoli del Pro Slider: la slide modello, in fila col suo numero (1.4.1457) */
.if-modello { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 8px; }
.if-modello-et { display: flex; align-items: center; gap: 4px; font-size: 12px; color: var(--olo-color-text, #374151); }
.if-dynamic-info {
  margin-top: 8px;
  padding: 10px 12px;
  background: rgb(var(--olo-primary-rgb, 232 98 42) / 0.08);
  border: 1px solid rgb(var(--olo-primary-rgb, 232 98 42) / 0.2);
  border-radius: 6px;
  font-size: 12px;
  color: #e8622a;
  text-align: center;
}
</style>
